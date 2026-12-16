<?php

declare(strict_types=1);

use App\Modules\GreetingModule;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use Psr\Http\Message\ServerRequestFactoryInterface;

$container = require dirname(__DIR__) . '/bootstrap/container.php';

$registry = $container->get(ModuleRegistry::class);

$registry->register(
    new ModuleDefinition(
        id: 'app.greeting',
        moduleClass: GreetingModule::class,
        origin: ModuleOrigin::Community,
    ),
);

$registry->enable('app.greeting');

$application = $container
    ->get(ApplicationFactory::class)
    ->create($registry);

$request = $container
    ->get(ServerRequestFactoryInterface::class)
    ->createServerRequest('GET', '/api/greeting');

$response = $application->handle($request);

$status = $response->getStatusCode();
$body = (string) $response->getBody();

printf("HTTP status: %d\n", $status);
printf("Response: %s\n", $body);

if ($status !== 200) {
    throw new RuntimeException('Unexpected HTTP status.');
}

if ($body !== 'Hello Marc-Antoine, welcome to NomadeHome!') {
    throw new RuntimeException('Unexpected response body.');
}

printf(
    "Peak memory: %.2f MiB\n",
    memory_get_peak_usage(true) / 1024 / 1024,
);

echo "HTTP module smoke test passed.\n";