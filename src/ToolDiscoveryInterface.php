<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\AiEntry;

/**
 * MCP server tool discovery registers classes matching configured file globs in {@see ToolsInterface}.
 *
 * @see \Switon\Mcp\ToolDiscovery
 */
#[AiEntry('mcp-discovery', 'mcp-tool-discovery')]
interface ToolDiscoveryInterface
{
    /**
     * Scan configured globs and {@see ToolsInterface::add()} missing names.
     * A registered name wins even when hidden. Registering the same class under
     * an alias leaves its discovered name available. Missing globs are a no-op.
     */
    public function discover(): void;
}
