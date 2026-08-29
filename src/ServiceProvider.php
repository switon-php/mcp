<?php

declare(strict_types=1);

namespace Switon\Mcp;

use Switon\Core\Attribute\Autowired;
use Switon\Core\ContainerInterface;
use Switon\Core\ServiceProviderInterface;

/**
 * Run discovery on boot after the container has resolved the configured catalog.
 *
 * Road-signs:
 * - tool registration and discovery: ToolsInterface / ToolDiscoveryInterface
 * - tool implementation and schema: ToolInterface / ToolSchema
 * - argument binding and invocation: ArgumentBinderInterface / ProtocolHandlerInterface
 * - HTTP and stdio serving: HttpServerInterface / StdioServerInterface
 * - call lifecycle: ToolCalling / ToolCalled
 *
 * @see \Switon\Mcp\ToolsInterface
 * @see \Switon\Mcp\ToolDiscoveryInterface
 * @see \Switon\Mcp\HttpServerInterface
 * @see \Switon\Mcp\StdioServerInterface
 */
class ServiceProvider implements ServiceProviderInterface
{
    #[Autowired] protected ToolDiscoveryInterface $toolDiscovery;

    public function register(ContainerInterface $container): void
    {
    }

    public function boot(): void
    {
        $this->toolDiscovery->discover();
    }
}
