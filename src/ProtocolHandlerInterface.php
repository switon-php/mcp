<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\AiEntry;

/**
 * Handles one inbound MCP JSON-RPC request.
 *
 * Road-signs:
 * - server identity and protocol negotiation: ServerInfoInterface
 * - notification handling: NotificationsInterface
 * - tool result and outgoing envelope: ToolCalled / TransportWrite
 *
 * @see \Switon\Mcp\ToolInterface Publish a tool
 * @see \Switon\Mcp\StdioServerInterface
 * @see \Switon\Mcp\HttpServerInterface
 * @see \Switon\Mcp\Event\ToolCalled
 * @see \Switon\Mcp\Event\TransportWrite
 * @see \Switon\Mcp\ProtocolHandler
 */
#[AiEntry('mcp-server', 'mcp-protocol', 'json-rpc')]
interface ProtocolHandlerInterface
{
    /**
     * Require JSON-RPC `2.0` and an integer or nonblank string when `id` is present.
     * A `tools/call` without an ID skips lookup, tool events and application code.
     *
     * @param array<string, mixed> $request Decoded JSON-RPC request payload.
     *
     * @return array<string, mixed> Reply envelope, or an empty array for no reply.
     */
    public function handle(array $request, ToolsInterface $tools): array;
}
