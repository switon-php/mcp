<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Throwable;

/**
 * One MCP tool call outcome: payload in {@see $content}, failure flag in {@see $isError}.
 *
 * Return this from {@see ToolInterface::call()} to mark a domain failure explicitly.
 * A throwable sets isError and exposes its class and message in the default text block.
 *
 * @see \Switon\Mcp\ProtocolHandler::call()
 */
class ToolResult
{
    public function __construct(
        public mixed $content = '',
        public bool $isError = false,
    ) {
        if ($this->content instanceof Throwable) {
            $this->isError = true;
        }
    }
}
