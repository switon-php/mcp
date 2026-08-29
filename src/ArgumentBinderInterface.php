<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\AiEntry;

/**
 * Prepare top-level MCP tool arguments before invocation.
 *
 * Guidance: validate nested values, enums and business rules in the tool.
 *
 * @see \Switon\Mcp\ArgumentBinder
 */
#[AiEntry('mcp-arguments')]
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
