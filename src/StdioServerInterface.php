<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\AiEntry;

/**
 * Serve MCP over stdin and stdout until the input stream closes.
 *
 * @see \Switon\Mcp\Command\McpCommand
 * @see \Switon\Mcp\Transport\StdioTransportInterface
 * @see \Switon\Mcp\StdioServer
 * @see \Switon\Mcp\HttpServerInterface
 */
#[AiEntry('mcp-stdio', 'mcp-stdio-server')]
interface StdioServerInterface
{
    /** Runs until stdin closes. */
    public function serve(): void;
}
