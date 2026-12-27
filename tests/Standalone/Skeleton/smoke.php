<?php

declare(strict_types=1);

use App\Bootstrap;
use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\CommandTester;

$skeletonDirectory = dirname(__DIR__, 3) . '/packages/skeleton';

require $skeletonDirectory . '/vendor/autoload.php';

/** Fail even when PHP assertions are disabled in the local environment. */
function checkSkeleton(bool $passed, string $message): void
{
    if (!$passed) {
        throw new RuntimeException($message);
    }
}

$bootstrap = new Bootstrap();
$app = $bootstrap->runtime->application;
$response = $app->handle(new ServerRequest('GET', '/api/status'));
checkSkeleton($response->getStatusCode() === 200, 'Expected HTTP 200.');
checkSkeleton(str_starts_with($response->getHeaderLine('Content-Type'), 'application/json'), 'Expected JSON.');
checkSkeleton(json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR) === ['status' => 'ok'], 'Unexpected status.');

foreach ([['POST', '/api/status', 405], ['GET', '/missing', 404]] as [$method, $path, $expected]) {
    $response = $app->handle(new ServerRequest($method, $path));
    checkSkeleton($response->getStatusCode() === $expected, "Unexpected response for $method $path.");
}

$console = $bootstrap->console();
/** Check that the CLI exposes the configured origin and activation state. */
function checkStatusModule(Bootstrap $bootstrap, string $state): void
{
    $tester = new CommandTester($bootstrap->console()->find('module:list'));
    checkSkeleton($tester->execute([]) === 0, 'module:list failed.');
    $output = $tester->getDisplay();
    checkSkeleton(preg_match('/nomadrelay\.status\s+built-in\s+' . $state . '\b/', $output) === 1, $output);
}

checkStatusModule($bootstrap, 'enabled');
foreach (['route:list' => '/api/status', 'diagnostic:run' => 'route.conflicts.none'] as $command => $expected) {
    $tester = new CommandTester($console->find($command));
    checkSkeleton($tester->execute([]) === 0, "$command failed.");
    checkSkeleton(str_contains($tester->getDisplay(), $expected), $tester->getDisplay());
}

// Change a private copy of the configuration without editing the application.
$modules = require $skeletonDirectory . '/config/modules.php';
$modules['nomadrelay.status']['enabled'] = false;
$disabled = new Bootstrap($modules);
checkStatusModule($disabled, 'disabled');
$response = $disabled->runtime->application->handle(new ServerRequest('GET', '/api/status'));
checkSkeleton($response->getStatusCode() === 404, 'Disabled module still serves its route.');

$routes = new CommandTester($disabled->console()->find('route:list'));
checkSkeleton($routes->execute([]) === 0, 'route:list failed.');
checkSkeleton(!str_contains($routes->getDisplay(), '/api/status'), 'Disabled route appears in the CLI.');

// A string such as "false" must never activate a module through PHP truthiness.
$modules['nomadrelay.status']['enabled'] = 'false';
try {
    new Bootstrap($modules);
    throw new RuntimeException('Accepted a non-boolean activation flag.');
} catch (InvalidArgumentException $error) {
    checkSkeleton(str_contains($error->getMessage(), 'nomadrelay.status'), $error->getMessage());
}

echo "Skeleton HTTP and console checks passed.\n";
