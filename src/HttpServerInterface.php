<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\AiEntry;
use Switon\Http\ResponseInterface;

/**
 * Serve MCP requests from an application HTTP controller.
 *
 * Road-signs:
 * - incoming session ID, headers and credentials: SessionInterface
 * - HTTP negotiation and response status: HttpTransportInterface
 *
 * @see \Switon\Mcp\SessionInterface
 * @see \Switon\Mcp\Transport\HttpTransportInterface
 * @see \Switon\Mcp\HttpServer
 * @see \Switon\Mcp\StdioServerInterface
 */
#[AiEntry('mcp-http', 'mcp-http-server')]
interface HttpServerInterface
{
    /** Handle one POST. A successful notification returns HTTP 202 without a body. */
    public function handle(): ResponseInterface;

    /** Acknowledge DELETE. Remove application-owned state separately if needed. */
    public function terminate(): ResponseInterface;
}
