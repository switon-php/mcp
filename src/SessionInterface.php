<?php

declare(strict_types=1);

namespace Switon\Mcp;

/**
 * Current MCP call facade: session id, HTTP headers, access credentials.
 *
 * Streamable HTTP: each POST carries client headers + {@see Transport\HttpTransportInterface::SESSION_HEADER}.
 * Values come from the current request. The application validates credentials and owns any stored state.
 *
 * @see \Switon\Mcp\Session
 */
interface SessionInterface
{
    /** Incoming session id, or null when absent. Initialization sets the outgoing header separately. */
    public function getId(): ?string;

    /** Case-insensitive header read. */
    public function header(string $name, ?string $default = null): ?string;

    /**
     * Normalized request headers (empty when no HTTP request).
     *
     * @return array<string, string>
     */
    public function headers(): array;

    /**
     * Credential material for the call: Bearer first, else query <code>access_key</code>.
     */
    public function getAccessKey(): ?string;
}
