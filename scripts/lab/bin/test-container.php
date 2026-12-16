<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleRegistry;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Log\LoggerInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

$container = new ContainerFactory()->create();
$services = [
    ContainerInterface::class,
    ModuleRegistry::class,
    ModuleLoaderFactory::class,
    ApplicationFactory::class,
    ConsoleFactory::class,
    ResponseFactoryInterface::class,
    ServerRequestFactoryInterface::class,
    StreamFactoryInterface::class,
    UploadedFileFactoryInterface::class,
    LoggerInterface::class,
];

foreach ($services as $id) {
    $service = $container->get($id);
    if (!$service instanceof $id) {
        throw new RuntimeException("Unexpected service for $id");
    }
    printf("[OK] %s => %s\n", $id, $service::class);
}

if ($container !== $container->get(ContainerInterface::class)) {
    throw new RuntimeException('PSR-11 identity mismatch.');
}

printf("Peak PHP memory: %.2f MiB\n", memory_get_peak_usage(true) / 1048576);
printf("Container smoke test passed (%d services).\n", count($services));