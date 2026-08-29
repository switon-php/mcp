# MCP Package {#mcp-package}

Use `switon/mcp` to publish application tools. To call a remote server from an agent, use `switon/mcp-client`. Both stdio and HTTP use the same tool classes and argument binder.

## Installation {#installation}

**Requirements:** PHP 8.3+

```bash
composer require switon/mcp
```

Composer installs `switon/http` with this package. Only the HTTP entry needs an application route.

## Quick Start {#quick-start}

Start with the [standalone greeting example](../README.md) or expose an existing application service. For an `App\Service\OrderService` with `statusOf(int $id): string`, save this class as `app/Mcp/Tool/OrderStatusTool.php`.

```php
namespace App\Mcp\Tool;

use App\Service\OrderService;
use Switon\Core\Attribute\Autowired;
use Switon\Mcp\AbstractTool;
use Switon\Mcp\ToolSchema;

class OrderStatusTool extends AbstractTool
{
    #[Autowired] protected OrderService $orderService;

    public function schema(string $name): ToolSchema
    {
        return $this->schema ??= new ToolSchema(
            description: 'Look up the current status of one order.',
            properties: ['orderId' => ['type' => 'integer']],
            required: ['orderId'],
        );
    }

    public function call(string $name, array $arguments): string
    {
        return $this->orderService->statusOf($arguments['orderId']);
    }
}
```

### How do I test the first call? {#first-call}

The Switon skeleton provides `bin/mcp-serve`, which runs `mcp:serve`. From the application root, pipe one JSON message per line. The example assumes an order service that can read order 42.

```bash
bash bin/mcp-serve <<'MCP'
{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-03-26","capabilities":{},"clientInfo":{"name":"demo","version":"1"}}}
{"jsonrpc":"2.0","method":"notifications/initialized"}
{"jsonrpc":"2.0","id":2,"method":"tools/list"}
{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"order_status","arguments":{"orderId":"42"}}}
MCP
```

Expect three responses. The notification produces no line. Check that the catalog lists `order_status` and the last response contains `result.content[0].text`. The binder passes integer `42` to your service.

### How do I connect Switon MCP Client? {#connect}

In the client’s `~/.switon/mcp.yml`, point `cwd` at the server application.

```yaml
orders:
  command: bash
  args: [bin/mcp-serve]
  cwd: /srv/orders
```

Here `orders` is the client’s local server id and `order_status` is the tool name. With the client tools enabled, call `mcp_tools` with `{"server":"orders"}` and then `mcp_call` with `{"server":"orders","tool":"order_status","arguments":{"orderId":42}}`.

## Core Concepts {#core-concepts}

### Catalog {#catalog}

Discovery removes the `Tool` suffix and converts the class name to snake case. `OrderStatusTool` becomes `order_status`. The registry checks **names**. A configured entry wins a collision, but registering the class as `order_get_status` leaves `order_status` available for discovery. See [explicit registration](#configuration) to publish one name only.

| Lookup | Meaning |
| --- | --- |
| `has($name)` | The name is registered, even when hidden |
| `get($name)` | The published tool or `null` |
| `all()` | All currently published tools |

Returning `null` from `schema()` hides the name from listing and invocation. The catalog and binder can both ask for a schema. Cache a fixed schema with `$this->schema ??=`. If visibility depends on the caller, evaluate that condition on each lookup before returning a cached schema.

### Arguments {#arguments}

`Switon\Mcp\ArgumentBinderInterface` prepares the arguments object before `call()`.

- A property `default` fills a missing key.
- `required` uses `isset`, so an explicit `null` still fails.
- `string` accepts a string, or an int/float rendered with `(string)`.
- `integer` accepts an int, or a signed decimal string within the PHP integer range. An out-of-range value fails before the tool runs.
- Booleans fail both of those types. `"1"` and `1` still coerce into each other.
- Other schema types are left unchanged.
- Extra keys are kept. `additionalProperties: false` is written into the published schema only when you pass that flag. The binder does not reject extra keys.

Validate nested values, enum choices and business rules in your tool before acting on them.

### Call result {#call-result}

A successful call produces one text block. Strings pass through. Other JSON-compatible values become JSON text, including `true`, `false` and `null`. An array result from the order service could look like this on the wire.

```json
{"jsonrpc":"2.0","id":3,"result":{"content":[{"type":"text","text":"{\"orderId\":42,\"status\":\"paid\"}"}]}}
```

| Input or outcome | Default response |
| --- | --- |
| `tools/call` with no `id` | No invocation and no JSON-RPC reply |
| Missing or incorrect `jsonrpc` version | `-32600`. Send the string `"2.0"` |
| Explicit invalid `id` on any method | `-32600` with a null response ID. Use an integer or nonblank string |
| Missing tool name, null arguments or a nonempty argument list | `-32602` before lookup |
| Unknown or hidden tool, binder rejection, thrown handler exception | `result.isError: true` with class and message in the text block |
| `new ToolResult($content, isError: true)` | Tool error with application-defined content |

Omit `arguments` or send `{}` for a tool with no inputs. The associative JSON decoder represents both nested `{}` and `[]` as an empty PHP array. The default handler accepts either empty form. Use [a custom handler](faq.md#promote-invalid-params) if binder failures should become protocol errors.

`ToolCalling` runs before binding. `ToolCalled` sees the argument map after the first event and the encoded tool result. It can replace the result. An unknown or hidden tool skips both events. See [event order](faq.md#events).

### Transport {#transport}

Stdio reads one JSON object per line until EOF. Keep stdout for protocol replies. Diagnostics belong on stderr. Invalid JSON and non-object lines are logged and skipped.

Skeleton already registers `/mcp`. Update its existing controller instead of registering a second route. For a new host, apply your application’s access checks to both actions below. A successful notification receives HTTP 202 with no body. A malformed notification returns 400 and a failing notification handler returns 500. A tool failure reported in `result.isError` still returns HTTP 200.

```php
namespace App\Controller;

use Switon\Core\Attribute\Autowired;
use Switon\Http\Controller;
use Switon\Http\ResponseInterface;
use Switon\Mcp\HttpServerInterface;
use Switon\Routing\Attribute\DeleteMapping;
use Switon\Routing\Attribute\PostMapping;
use Switon\Routing\Attribute\RequestMapping;

#[RequestMapping('/mcp')]
class McpController extends Controller
{
    #[Autowired] protected HttpServerInterface $httpServer;

    #[PostMapping('')]
    public function indexAction(): ResponseInterface
    {
        return $this->httpServer->handle();
    }

    #[DeleteMapping('')]
    public function deleteAction(): ResponseInterface
    {
        return $this->httpServer->terminate();
    }
}
```

Send `Accept: application/json, text/event-stream`. A successful initialization issues a 20-character `Mcp-Session-Id` header. The client can send it back on later requests. `SessionInterface` reads the current request. DELETE returns 204. The package keeps no session registry and does not authenticate callers or revoke stored state.

`resources/list` and `prompts/list` return empty lists. The default server provides no GET event stream.

## Configuration {#configuration}

To publish only `order_get_status`, register that name and remove the default discovery glob. An empty map alone leaves the merged default in place.

```yaml
# switon.yml
Switon\Mcp\ToolsInterface:
  tools:
    order_get_status: App\Mcp\Tool\OrderStatusTool

Switon\Mcp\ToolDiscoveryInterface:
  files:
    '@app/Mcp/Tool/*Tool.php': null

Switon\Mcp\ServerInfoInterface:
  name: my-app
  version: '1.0.0'
```

The initialization result uses `ServerInfoInterface` for `name`, `version`, optional `description` (sent as `instructions`), and the protocol version used when the client does not request `2025-03-26` or `2024-11-05`.

When `Origin` is present, an empty `allowedOrigins` allows only the request's own scheme and host. Additional origins can be listed explicitly.

```yaml
Switon\Mcp\Transport\HttpTransportInterface:
  allowedOrigins:
    - https://app.example.com
```

### Option Discovery {#option-discovery}

```bash
bash bin/console config:options 'Switon\Mcp\ToolsInterface'
bash bin/console config:options 'Switon\Mcp\ToolDiscoveryInterface'
bash bin/console config:options 'Switon\Mcp\ServerInfoInterface'
bash bin/console config:options 'Switon\Mcp\Transport\HttpTransportInterface'
```

## Keep in Mind {#keep-in-mind}

- A tool missing from `tools/list` usually has `schema()` returning `null`, or discovery skipped the name because it was already registered.
- Binder failures are tool results unless a custom `ProtocolHandler::call()` lets `InvalidParamsException` escape.
- HTTP `Accept` must include both `application/json` and `text/event-stream`.

## Next {#next}

- **To debug behavior and defaults:** [FAQ](faq.md#mcp-faq)
- **To understand the trade-offs:** [Design Rationale](design.md#design-rationale)
