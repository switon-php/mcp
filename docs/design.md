# Design Rationale {#design-rationale}

## Core Problem {#core-problem}

A model asks for order `"42"`. A CLI process and an HTTP controller should agree on which tool handles the request, which value reaches PHP and what the model sees if the order is missing.

## Primary Goal {#primary-goal}

The tool author describes inputs in `schema()` and runs application code in `call()`. The same class can serve both transports. A simple tool can return a string or an array without constructing a JSON-RPC envelope.

## Core Choice {#core-choice}

### Why separate registration from publication?

An explicit name reserves a slot before discovery runs. Returning `null` from `schema()` hides that entry from listing and lookup. Discovery still sees the reserved name and cannot fill it with another class. A different alias leaves the conventional name free. See [catalog lookup](README.md#catalog).

### Why require an id before invoking a tool?

A tool can change application state. The server checks the JSON-RPC version and request ID before looking up the tool. A call without an ID cannot receive a result, so the server skips it. Reusing an ID does not deduplicate calls.

### Which mistake can the model correct?

A missing tool name leaves the server without a call to bind. The protocol handler returns a JSON-RPC error. A missing `orderId` on a named tool can be explained in a tool result. The default binder reports that failure before the application runs. A client can then supply the missing argument.

An initialization notification has no request ID to match against a reply. HTTP clients use the delivery status to decide whether to continue. Reporting a failed notification as HTTP 200 would let the next call proceed after an incomplete handshake.

## Trade-Off {#trade-off}

The binder accepts common scalar variations and checks required fields. A signed decimal string must still fit a PHP integer. A saturated cast could select another order. Nested values, enums and business rules remain the application’s responsibility.

The default result is one text block. A string passes through, while an array becomes JSON text. `ToolResult` lets a tool mark a failure explicitly. Thrown exceptions expose their class and message, so use a deliberate error payload when callers need a different explanation.

## Deliberate Simplicity {#deliberate-simplicity}

The HTTP transport reads headers, issues an id and writes a response. The application owns routes, caller identity and persistent state. A stdio process uses the same protocol handler without an HTTP route. Neither transport requires application tools to manage a connection.

## See also {#see-also}

- [Guide](README.md#mcp-package)
- [FAQ](faq.md#mcp-faq)
