<?php

declare(strict_types=1);

use App\Bootstrap;
use Nyholm\Psr7\ServerRequest;
use Symfony\Component\Console\Tester\CommandTester;

require dirname(__DIR__) . '/vendor/autoload.php';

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
checkSkeleton($console->has('module:list'), 'Missing module:list.');
foreach (['route:list' => '/api/status', 'diagnostic:run' => 'route.conflicts.none'] as $command => $expected) {
    $tester = new CommandTester($console->find($command));
    checkSkeleton($tester->execute([]) === 0, "$command failed.");
    checkSkeleton(str_contains($tester->getDisplay(), $expected), $tester->getDisplay());
}

echo "Skeleton HTTP and console checks passed.\n";
