# Switon MCP Package

[![MCP CI](https://img.shields.io/github/actions/workflow/status/switon-php/mcp/ci.yml?branch=main&label=MCP%20CI)](https://github.com/switon-php/mcp/actions/workflows/ci.yml) [![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4)](https://www.php.net/)

Publish a PHP tool over stdio and HTTP with the same class. Switon discovers the tool, binds its arguments and turns the return value into MCP text.

## Installation

```bash
composer require switon/mcp
```

## Quick Start

Save this as `app/Mcp/Tool/GreetTool.php` in a Switon application.

```php
namespace App\Mcp\Tool;

use Switon\Mcp\AbstractTool;
use Switon\Mcp\ToolSchema;

class GreetTool extends AbstractTool
{
    public function schema(string $name): ToolSchema
    {
        return $this->schema ??= new ToolSchema(
            description: 'Greet a person by name.',
            properties: ['name' => ['type' => 'string']],
            required: ['name'],
        );
    }

    public function call(string $name, array $arguments): string
    {
        return 'Hello, ' . $arguments['name'] . '!';
    }
}
```

Start the stdio server with `bash bin/mcp-serve` in an app that uses the Switon skeleton. A client can now discover `greet` in `tools/list` and send this request after initialization.

```json
{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"greet","arguments":{"name":"Ada"}}}
```

The first text block reads `Hello, Ada!`. Omit `name` and the client receives a tool error it can correct. No HTTP controller is needed for stdio.

## Documentation

- [Guide](docs/README.md) — Publish a tool, choose its name and connect a client.
- [FAQ](docs/faq.md) — Why is a tool missing, listed twice or returning an error?
- [Design](docs/design.md) — Why do argument errors and protocol errors take different paths?

## License

MIT.
