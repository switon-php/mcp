# MCP FAQ {#mcp-faq}

Start with the [first tool call](README.md#first-call) to check discovery, binding and output together.

## Getting Started {#getting-started}

### How do I add a tool? {#add-tool}

Extend `Switon\Mcp\AbstractTool`, implement `schema()` and `call()`, and place the class in `app/Mcp/Tool/` with a `Tool` suffix. See [Quick Start](README.md#quick-start).

### What name do clients see? {#tool-name}

`OrderStatusTool` becomes `order_status`. An explicit entry wins when it uses the same name. A different key can publish a second name for that class. To publish only the alias, [remove the default discovery glob](README.md#configuration).

### How do I serve the catalog? {#serve}

For stdio, the Switon skeleton runs `mcp:serve` through `bash bin/mcp-serve`. For HTTP, add [a controller](README.md#transport) for POST and DELETE.

## Tools {#tools}

### Why is a class on disk missing from `tools/list`? {#tool-missing}

`schema()` returned `null`, or the name was already in the catalog so discovery skipped it. `has()` can still be true for a hidden name. See [Catalog](README.md#catalog).

### How do I turn discovery off? {#disable-discovery}

Clear the default glob. An empty `files` map is merged onto that default, so set the default key to null:

```yaml
Switon\Mcp\ToolDiscoveryInterface:
  files:
    '@app/Mcp/Tool/*Tool.php': null
```

A missing `app/Mcp/Tool/` directory is already a no-op.

### Can one class serve several names? {#several-names}

`schema()` and `call()` both receive the published name. Register the same class under more than one `tools` key when the names differ.

## Arguments {#arguments}

### Why did `false` fail on a string field? {#bool-rejected}

String and integer fields reject booleans. A declared boolean passes through unchanged. The binder accepts `"1"` for an integer field and `1` for a string field. Integers outside PHP’s range fail to avoid changing the requested ID. See [Arguments](README.md#arguments).

### Are extra fields an error? {#extra-fields}

No. The binder keeps them. Pass `additionalProperties: false` to `Switon\Mcp\ToolSchema` only when the published schema should say extras are disallowed. The binder still does not reject them.

### Does the binder validate nested objects? {#nested}

No. It fills defaults, checks `required`, and coerces top-level `string` and `integer` properties. Array and object values are unchanged.

## Protocol {#protocol}

### When is a failure JSON-RPC, and when is it `isError`? {#error-shape}

A missing tool name or a nonempty list in `arguments` produces `-32602`. A recognized call can still fail to find a published tool, bind its fields or complete its work. Those failures return `result.isError` so a client can display the reason. See [Call result](README.md#call-result).

### Why did my tool never run? {#call-id}

Send an integer or nonblank string `id` with `tools/call`. Zero is valid. Omitting the id suppresses both execution and the reply. An explicit invalid id returns `-32600`. An HTTP 202 alone does not prove that a tool ran.

### How do I surface binder failures as `-32602`? {#promote-invalid-params}

Override `Switon\Mcp\ProtocolHandler::call()` and inspect the `ToolResult` from `parent::call()`. If its `content` is an `InvalidParamsException`, throw that exception. The outer handler maps it to `-32602`.

### What do `ToolCalling` and `ToolCalled` change? {#events}

`TransportRead` observes a decoded request. For a published tool, `ToolCalling` can replace its arguments before binding. `ToolCalled` receives the pre-binding argument map and can replace the encoded result, including a binding failure. `TransportWrite` can replace the outgoing envelope. Unknown tools skip both tool events.

## Transports {#transports}

### Why did the server return HTTP 406? {#http-request}

Send `Accept: application/json, text/event-stream`. Both media types must be acceptable. `application/json-seq` is a different type and `q=0` excludes a type. A present `Origin` must be this host, or one of `allowedOrigins`. The body must be a JSON object. See [Configuration](README.md#configuration).

### Why did initialization fail after the version was negotiated? {#initialization}

Check the POST for `notifications/initialized`. HTTP 400 points to an invalid notification, such as `params: null`. For HTTP 500, check the application’s `NotificationsInterface` handler. A successful notification returns 202.

### Where does the session id come from? {#session-id}

`initialize` sets `Mcp-Session-Id` on the response. `SessionInterface::getId()` reads the incoming header, so the new id normally appears on the next request. The application owns any persistent state tied to it. DELETE returns 204 without deleting application data.

### How does a tool see the caller credential? {#access-key}

Inject `Switon\Mcp\SessionInterface`. `getAccessKey()` returns the `Authorization: Bearer` token, otherwise the `access_key` query value. This is the raw credential. Checking it is the app's job.

## Troubleshooting {#troubleshooting}

### `initialize` worked, but `tools/call` says the tool was not found {#not-found}

The name is not in `all()`. Check the published name, an explicit `tools` key, and whether `schema()` returns `null`. A numeric name is still a string on the wire. Send `"name":"123"` for a tool registered as `123`.

### Why did a new tool stay invisible after deployment? {#is-error}

Confirm the running server lists it, then refresh the client catalog. Switon MCP Client accepts `reload: true` on `mcp_tools`. The server advertises `listChanged: false`.

## Next {#next}

- [Guide](README.md#mcp-package)
- [Design Rationale](design.md#design-rationale)
