<?php

declare(strict_types=1);

namespace Switon\Mcp;

/**
 * Server identity and protocol negotiation for `initialize`.
 *
 * Road-signs:
 * - version negotiation: ProtocolHandler
 * - published tools: ToolsInterface
 *
 * @see \Switon\Mcp\ToolsInterface
 * @see \Switon\Mcp\ServerInfo
 * @see \Switon\Mcp\ProtocolHandler
 */
interface ServerInfoInterface
{
    /** Fallback when the requested protocol version is absent or unsupported. */
    public function getProtocolVersion(): string;

    public function getName(): string;

    public function getVersion(): string;

    /** Nonempty descriptions appear in the initialization result as `instructions`. */
    public function getDescription(): ?string;
}
