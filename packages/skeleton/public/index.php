<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Exception\Configuration\EnvironmentKeysLoadException;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $runtime = require dirname(__DIR__) . '/bootstrap/app.php';
} catch (
    EnvironmentKeysLoadException |
    InvalidConfigurationException |
    InvalidEnvironmentFileException |
    InvalidEnvironmentKeyException $exception
) {
    error_log('HTTP bootstrap failed: ' . $exception::class);

    $response = new JsonResponse(
        ['error' => 'Internal server error'],
        Response::HTTP_INTERNAL_SERVER_ERROR,
        ['Cache-Control' => 'no-store'],
    );

    $response->prepare(Request::createFromGlobals())->send();

    return;
}

if (!$runtime instanceof ApplicationRuntime) {
    throw new UnexpectedValueException(
        'The application bootstrap must return an ApplicationRuntime instance.'
    );
}

$request = Request::createFromGlobals();

$factory = new Psr17Factory();
$bridge = new PsrHttpFactory($factory, $factory, $factory, $factory);

$response = $runtime->application->handle(
    $bridge->createRequest($request)
);

new HttpFoundationFactory()->createResponse($response)->prepare($request)->send();
