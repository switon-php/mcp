<?php

declare(strict_types=1);

$packageVendor = dirname(__DIR__) . '/../vendor/autoload.php';
if (file_exists($packageVendor)) {
    require $packageVendor;
} else {
    $repoRoot = dirname(__DIR__, 4);
    require $repoRoot . '/vendor/autoload.php';
    require $repoRoot . '/tests/bootstrap.php';
}

use Switon\Mcp\ProtocolHandler;
use Switon\Mcp\Tools;
use Switon\Mcp\Transport\StdioTransport;
use Switon\Testing\Container;

$container = new Container();
$transport = $container->make(StdioTransport::class);
$request = ['jsonrpc' => '2.0', 'id' => 7, 'method' => 'ping'];
$response = $container->make(ProtocolHandler::class)->handle($request, $container->make(Tools::class));
$transport->write($request, $response);
