<?php

declare(strict_types=1);

use App\Services\GreetingService;
use NomadRelay\Container\ContainerFactory;

use function DI\autowire;

require dirname(__DIR__) . '/vendor/autoload.php';

$container = new ContainerFactory()->create([
    GreetingService::class => autowire()
        ->constructorParameter('applicationName', 'NomadeHome'),
]);

$service = $container->get(GreetingService::class);

if (!$service instanceof GreetingService) {
    throw new RuntimeException('Invalid greeting service.');
}

$message = $service->greet('Marc-Antoine');

if ($message !== 'Hello Marc-Antoine, welcome to NomadeHome!') {
    throw new RuntimeException('Unexpected greeting.');
}

echo $message . PHP_EOL;

printf("Peak memory: %.2f MiB\n", memory_get_peak_usage(true) / 1048576);

echo "Application service smoke test passed.\n";