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

$requestFactory = $container->get(
    ServerRequestFactoryInterface::class,
);

$scenarios = [
    '/api/greeting/welcome' => [
        'message' => 'Hello Lily, welcome to NomadeHome!',
    ],
    '/api/greeting/farewell' => [
        'message' => 'Goodbye Lily!',
    ],
];

foreach ($scenarios as $path => $expected) {
    $request = $requestFactory->createServerRequest('GET', $path);

    $response = $application->handle($request);

    $status = $response->getStatusCode();
    $body = (string) $response->getBody();

    printf("GET %s\n", $path);
    printf("HTTP status: %d\n", $status);
    printf("Response: %s\n", $body);

    if ($status !== 200) {
        throw new RuntimeException(sprintf(
            'Expected HTTP 200 for "%s". Received HTTP %d.',
            $path,
            $status,
        ));
    }

    $data = json_decode(
        $body,
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    if ($data !== $expected) {
        throw new RuntimeException(sprintf(
            'Unexpected controller response for "%s".',
            $path,
        ));
    }
}

printf(
    "Peak memory: %.2f MiB\n",
    memory_get_peak_usage(true) / 1024 / 1024,
);

echo "Controller discovery smoke test passed.\n";
