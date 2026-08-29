<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\AiEntry;

/**
 * MCP tool contract for the server. For a read-only tool, keep `call()` free of writes.
 * The tool schema describes inputs and cannot enforce read-only behavior.
 *
 * A `tools/call` request carries only `{name, arguments}`. Implement `schema()` and
 * `call()` for this shape. A null schema disables the tool. Explicit registrations
 * map names to classes in `Tools::$tools`.
 *
 * Guidance: Extend `AbstractTool` and cache the schema with `$this->schema ??= new ToolSchema(...)` because listing and binding can request it repeatedly.
 *
 * Road-signs:
 * - OrderStatusTool and first call: `switon/mcp/docs/README.md#quick-start`
 * - tool implementation / schema cache: AbstractTool
 * - explicit registration / filesystem discovery: Tools / ToolDiscovery
 * - MCP server request dispatch: ProtocolHandlerInterface
 * - tool parameters / explicit result: ToolSchema / ToolResult
 * - required arguments / defaults / scalar types: ArgumentBinderInterface
 *
 * @see \Switon\Ai\ToolInterface In-process agent tools (switon/ai)
 * @see \Switon\McpClient\ClientInterface::callTool() Invoke a remote tool (switon/mcp-client)
 * @see \Switon\Mcp\AbstractTool
 * @see \Switon\Mcp\Tools
 * @see \Switon\Mcp\ToolDiscovery
 * @see \Switon\Mcp\ProtocolHandlerInterface
 * @see \Switon\Mcp\ToolResult
 * @see \Switon\Mcp\ToolSchema
 * @see \Switon\Mcp\ArgumentBinderInterface
 */
#[AiEntry('mcp-tool', 'mcp')]
interface ToolInterface
{
    /**
     * Return null to hide this name from both listing and invocation.
     * Only cache a schema when it can be reused across names and callers.
     */
    public function schema(string $name): ?ToolSchema;

    /**
     * @param array<string, mixed> $arguments Bound by {@see ArgumentBinderInterface::bind()}
     *
     * @return mixed Strings pass through, other JSON values become text. Use
     *     {@see ToolResult} for an explicit failure. A returned throwable also marks failure.
     */
    public function call(string $name, array $arguments): mixed;
}
