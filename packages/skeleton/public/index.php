<?php

declare(strict_types=1);

use App\Bootstrap;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

$request = Request::createFromGlobals();
$factory = new Psr17Factory();
$bridge = new PsrHttpFactory($factory, $factory, $factory, $factory);
$response = new Bootstrap()->runtime->application->handle($bridge->createRequest($request));

new HttpFoundationFactory()->createResponse($response)->prepare($request)->send();
