<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Psr\EventDispatcher\EventDispatcherInterface;
use stdClass;
use Switon\Core\Attribute\Autowired;
use Switon\Core\Json;
use Switon\Mcp\Event\ToolCalled;
use Switon\Mcp\Event\ToolCalling;
use Switon\Mcp\Exception\InvalidParamsException;
use Switon\Mcp\Exception\ToolNotFoundException;
use Switon\Mcp\Exception\UnsupportedMethodException;
use Throwable;

use function array_is_list;
use function array_key_exists;
use function is_array;
use function is_int;
use function is_string;
use function str_starts_with;
use function trim;

/**
 * Default MCP JSON-RPC protocol handler.
 *
 * @see \Switon\Mcp\ProtocolHandlerInterface
 */
class ProtocolHandler implements ProtocolHandlerInterface
{
    /** @var list<string> */
    protected const SUPPORTED_PROTOCOL_VERSIONS = ['2025-03-26', '2024-11-05'];

    #[Autowired] protected ServerInfoInterface $serverInfo;
    #[Autowired] protected ArgumentBinderInterface $argumentBinder;
    #[Autowired] protected NotificationsInterface $notifications;
    #[Autowired] protected EventDispatcherInterface $eventDispatcher;

    public function handle(array $request, ToolsInterface $tools): array
    {
        $id = $request['id'] ?? null;
        if (array_key_exists('id', $request) && !is_int($id) && (!is_string($id) || trim($id) === '')) {
            return $this->error([], -32600, 'id must be an integer or a nonblank string');
        }

        if (($request['jsonrpc'] ?? null) !== '2.0') {
            return $this->error($request, -32600, 'jsonrpc must be "2.0"');
        }

        if (!array_key_exists('method', $request)) {
            return $this->error($request, -32600, 'method is required');
        }

        if (!is_string($request['method'])) {
            return $this->error($request, -32600, 'method must be a string');
        }

        $method = $request['method'];
        // A notification cannot acknowledge a side effect. Do not run it as a tool.
        if ($method === 'tools/call' && $id === null) {
            return [];
        }

        $params = array_key_exists('params', $request) ? $request['params'] : [];
        if (!is_array($params) || ($params !== [] && array_is_list($params))) {
            return $this->error($request, -32602, 'params must be an object');
        }

        try {
            if (str_starts_with($method, 'notifications/')) {
                if ($id !== null) {
                    return $this->error($request, -32600, 'Notifications must not include an id');
                }

                $this->notifications->handle($method, $params);

                return [];
            }

            $result = match ($method) {
                'initialize' => $this->initialize($params),
                'ping' => new stdClass(),
                'tools/list' => $this->listTools($tools),
                'tools/call' => $this->invokeTool($params, $tools),
                'resources/list' => ['resources' => []],
                'prompts/list' => ['prompts' => []],
                default => UnsupportedMethodException::raise('MCP method "{method}" is not supported. Use initialize, ping, tools/list, tools/call, resources/list or prompts/list.', ['method' => $method]),
            };
        } catch (UnsupportedMethodException|ToolNotFoundException $e) {
            return $this->error($request, -32601, $e->getMessage());
        } catch (InvalidParamsException $e) {
            return $this->error($request, -32602, $e->getMessage());
        } catch (Throwable $e) {
            return $this->error($request, -32000, $e->getMessage());
        }

        if ($id === null) {
            return [];
        }

        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ];
    }

    /**
     * @param array<string, mixed> $request
     *
     * @return array<string, mixed>
     */
    protected function error(array $request, int $code, string $message): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $request['id'] ?? null,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    protected function initialize(array $params): array
    {
        $serverInfo = $this->serverInfo;
        $requested = $params['protocolVersion'] ?? null;
        $protocolVersion = is_string($requested) && in_array($requested, self::SUPPORTED_PROTOCOL_VERSIONS, true)
            ? $requested
            : $serverInfo->getProtocolVersion();

        $result = [
            'protocolVersion' => $protocolVersion,
            'capabilities' => [
                'tools' => ['listChanged' => false],
            ],
            'serverInfo' => [
                'name' => $serverInfo->getName(),
                'version' => $serverInfo->getVersion(),
            ],
        ];

        $instructions = $serverInfo->getDescription();
        if ($instructions !== null && $instructions !== '') {
            $result['instructions'] = $instructions;
        }

        return $result;
    }

    /**
     * Publish the registry name, description and input schema for each visible tool.
     *
     * @return array<string, mixed>
     */
    protected function listTools(ToolsInterface $tools): array
    {
        $listed = [];
        foreach ($tools->all() as $name => $tool) {
            $name = (string)$name;
            $schema = $tool->schema($name);
            if ($schema === null) {
                continue;
            }

            $listed[] = [
                'name' => $name,
                'description' => (string) ($schema->definition['description'] ?? ''),
                'inputSchema' => $schema->jsonSchema(),
            ];
        }

        return ['tools' => $listed];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    protected function invokeTool(array $params, ToolsInterface $tools): array
    {
        $name = $params['name'] ?? null;
        if (!is_string($name) || $name === '') {
            InvalidParamsException::raise('name is required for tools/call. Use the name returned by tools/list.');
        }

        $arguments = array_key_exists('arguments', $params) ? $params['arguments'] : [];
        if (!is_array($arguments) || ($arguments !== [] && array_is_list($arguments))) {
            InvalidParamsException::raise('arguments must be an object');
        }

        $tool = $tools->get($name);
        if ($tool === null) {
            $result = new ToolResult(ToolNotFoundException::of(
                'MCP tool "{name}" was not found.',
                ['name' => $name],
            ));
        } else {
            $calling = new ToolCalling($name, $tool, $arguments);
            $this->eventDispatcher->dispatch($calling);
            $arguments = $calling->arguments;
            $result = $this->call($tool, $name, $arguments);
        }

        $content = $result->content;
        if ($content instanceof Throwable) {
            $content = ['class' => $content::class, 'content' => $content->getMessage()];
        }
        $text = Json::text($content);

        $encoded = [
            'content' => [
                ['type' => 'text', 'text' => $text],
            ],
        ];
        if ($result->isError) {
            $encoded['isError'] = true;
        }

        if ($tool === null) {
            return $encoded;
        }

        $called = new ToolCalled($name, $tool, $arguments, $encoded);
        $this->eventDispatcher->dispatch($called);

        return $called->result;
    }

    /**
     * Run one resolved tool after {@see Event\ToolCalling}.
     *
     * The default catches binder and handler exceptions as failed tool results.
     * An override can rethrow {@see InvalidParamsException} from the result content
     * to return a JSON-RPC parameter error instead.
     *
     * @param array<string, mixed> $arguments
     */
    protected function call(ToolInterface $tool, string $name, array $arguments): ToolResult
    {
        try {
            $schema = $tool->schema($name);
            if ($schema === null) {
                ToolNotFoundException::raise('MCP tool "{name}" was not found.', ['name' => $name]);
            }

            $return = $tool->call($name, $this->argumentBinder->bind($schema, $arguments));

            return $return instanceof ToolResult ? $return : new ToolResult($return);
        } catch (Throwable $e) {
            return new ToolResult($e);
        }
    }
}
