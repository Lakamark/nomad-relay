<?php

declare(strict_types=1);

use App\Logging\ApplicationLogger;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

$container = require dirname(__DIR__) . '/bootstrap/container.php';

$logger = $container->get(LoggerInterface::class);

if (!$logger instanceof ApplicationLogger) {
    throw new RuntimeException('Unexpected logger implementation.');
}

if ($logger !== $container->get(ApplicationLogger::class)) {
    throw new RuntimeException('Logger instance is not shared.');
}

$route = new RouteDefinition(
    name: 'app.failure',
    path: '/failure',
    methods: ['GET'],
    handler: static function (Request $request): Response {
        throw new RuntimeException('Intentional application failure.');
    },
);

$application = $container
    ->get(ApplicationFactory::class)
    ->create(
        registry: $container->get(ModuleRegistry::class),
        applicationRoutes: [$route],
    );

$request = $container
    ->get(ServerRequestFactoryInterface::class)
    ->createServerRequest('GET', '/failure');

$response = $application->handle($request);

printf("HTTP status: %d\n", $response->getStatusCode());
printf("Logged errors: %d\n", $logger->errorCount());

if ($response->getStatusCode() !== 500) {
    throw new RuntimeException('Expected HTTP 500.');
}

if ($logger->errorCount() !== 1) {
    throw new RuntimeException('Expected exactly one logged error.');
}

printf(
    "Peak memory: %.2f MiB\n",
    memory_get_peak_usage(true) / 1024 / 1024,
);

echo "Bootstrap logger smoke test passed.\n";