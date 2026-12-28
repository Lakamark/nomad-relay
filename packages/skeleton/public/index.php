<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationRuntime;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

$runtime = require dirname(__DIR__) . '/bootstrap/app.php';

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
