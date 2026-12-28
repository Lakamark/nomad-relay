<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationRuntime;
use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

$skeletonDirectory = dirname(__DIR__, 3) . '/packages/skeleton';

require $skeletonDirectory . '/vendor/autoload.php';

/**
 * Fail a smoke check even when PHP assertions are disabled.
 */
function checkSkeleton(bool $passed, string $message): void
{
    if (!$passed) {
        throw new RuntimeException($message);
    }
}

// Verify the shared application bootstrap.
$runtime = require $skeletonDirectory . '/bootstrap/app.php';

checkSkeleton(
    $runtime instanceof ApplicationRuntime,
    'Expected an application runtime.'
);

$app = $runtime->application;

// Verify the default status endpoint.
$response = $app->handle(new ServerRequest('GET', '/api/status'));

checkSkeleton(
    $response->getStatusCode() === 200,
    'Expected HTTP 200.'
);

checkSkeleton(
    str_starts_with($response->getHeaderLine('Content-Type'), 'application/json'),
    'Expected JSON.'
);

checkSkeleton(
    json_decode(
        (string) $response->getBody(),
        true,
        flags: JSON_THROW_ON_ERROR
    ) === ['status' => 'ok'],
    'Unexpected status.'
);

// Verify HTTP error handling.
foreach ([
             ['POST', '/api/status', 405],
             ['GET', '/missing', 404],
         ] as [$method, $path, $expected]) {
    $response = $app->handle(new ServerRequest($method, $path));

    checkSkeleton(
        $response->getStatusCode() === $expected,
        "Unexpected response for $method $path."
    );
}

// Verify the shared console bootstrap.
$console = require $skeletonDirectory . '/bootstrap/console.php';

checkSkeleton(
    $console instanceof Application,
    'Expected a console application.'
);

// Verify the default module registration.
$tester = new CommandTester($console->find('module:list'));

checkSkeleton(
    $tester->execute([]) === 0,
    'module:list failed.'
);

$output = $tester->getDisplay();

checkSkeleton(
    preg_match('/nomadrelay\.status\s+built-in\s+enabled\b/', $output) === 1,
    $output
);

// Verify route inspection and Toolkit diagnostics.
foreach ([
             'route:list' => '/api/status',
             'diagnostic:run' => 'route.conflicts.none',
         ] as $command => $expected) {
    $tester = new CommandTester($console->find($command));

    checkSkeleton(
        $tester->execute([]) === 0,
        "$command failed."
    );

    checkSkeleton(
        str_contains($tester->getDisplay(), $expected),
        $tester->getDisplay()
    );
}

echo "Skeleton HTTP and console checks passed.\n";
