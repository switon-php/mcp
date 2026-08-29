<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\AiEntry;

/**
 * Bind incoming `tools/call` arguments on the MCP server before invoking the tool.
 *
 * Guidance: validate nested values, enums and business rules in the tool.
 *
 * @see \Switon\Mcp\ToolInterface::schema() Argument definitions
 * @see \Switon\Mcp\ToolInterface::call() Receives bound values
 * @see \Switon\Mcp\ArgumentBinder
 */
#[AiEntry('mcp-arguments', 'mcp-server-arguments')]
interface ArgumentBinderInterface
{
    /**
     * Fill property defaults, reject missing required, coerce string/integer when declared.
     * Required keys cannot be null. Optional nulls and extra keys pass through.
     * String and integer fields reject booleans. Other schema types are left unchanged.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     *
     * @throws Exception\InvalidParamsException For missing required values, invalid
     *     scalar types or an integer outside the PHP range.
     */
    public function bind(ToolSchema $schema, array $arguments): array;
}
