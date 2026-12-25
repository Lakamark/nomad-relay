# Test a Community module over HTTP

This example checks the response a client receives from a module. It uses
Core's HTTP pipeline and Toolkit's test application. You can run it without
a console entry point, generator, web server or PHPUnit test class.

## Run the example

Use a checkout of the monorepo that includes `ModuleTestApplication`.
From the repository root, run `composer install:toolkit`. Save the following
code as `check-greeting.php` at the repository root.

```php
<?php

declare(strict_types=1);

namespace Example;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Toolkit\Testing\ModuleTestApplication;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

require __DIR__ . '/packages/toolkit/vendor/autoload.php';

/** Provides the greeting configured for this test. */
final readonly class GreetingService
{
    /** Sets the greeting prefix. */
    public function __construct(public string $prefix)
    {
    }
}

/** Exposes a greeting and a JSON echo endpoint. */
final class GreetingModule extends AbstractHttpModule
{
    /** Receives the service registered by the test. */
    public function __construct(private readonly GreetingService $service)
    {
    }

    /** Greets the person named in the query string. */
    #[Route('greeting.show', '/api/greeting', ['GET'])]
    public function show(Request $request): JsonResponse
    {
        $name = $request->query->getString('name', 'World');

        return new JsonResponse(['message' => $this->service->prefix . ' ' . $name]);
    }

    /** Returns the submitted JSON object and client header. */
    #[Route('greeting.echo', '/api/greeting/echo', ['POST'])]
    public function echoPayload(Request $request): JsonResponse
    {
        return new JsonResponse([
            'data' => $request->toArray(),
            'client' => $request->headers->get('X-Client-Name'),
        ]);
    }
}

$app = ModuleTestApplication::create(
    modules: ['app.greeting' => GreetingModule::class],
    services: [GreetingService::class => new GreetingService('Bonjour')],
);

$response = $app->get('/api/greeting', query: ['name' => 'Lily']);
$body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

if ($response->getStatusCode() !== 200 || $body !== ['message' => 'Bonjour Lily']) {
    throw new \RuntimeException('Unexpected greeting response.');
}

echo $body['message'], PHP_EOL;
```

Run `php check-greeting.php`. A successful run prints `Bonjour Lily`.
Change the service prefix and run the script again to see the check fail.
Restore the prefix before continuing.

## Send JSON and headers

Append this block to the same script and run it again.

```php
$response = $app->postJson(
    uri: '/api/greeting/echo',
    data: ['location' => 'Montréal', 'active' => true],
    headers: ['X-Client-Name' => 'NomadeHome'],
);

$body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

if ($response->getStatusCode() !== 200 || $body !== [
    'data' => ['location' => 'Montréal', 'active' => true],
    'client' => 'NomadeHome',
]) {
    throw new \RuntimeException('Unexpected JSON response.');
}
```

JSON methods set `Content-Type` and `Accept` to `application/json` by default.
Custom headers override these defaults. Encoding failures throw `JsonException`
before dispatch. Use `request()` with a raw string body and your own content
type to exercise malformed JSON or another format.

## Combine query parameters

```php
$response = $app->get('/api/greeting?name=Alex&lang=fr', query: ['name' => 'Lily']);
```

The handler receives `name=Lily` and `lang=fr`. An explicit key replaces the
entire matching top-level value, including a nested array. For example,
passing `['filter' => ['city' => 'Québec']]` replaces an existing
`filter[unit]=celsius`. Include both fields to keep both.

When you supply a nonempty query array, Toolkit parses and rebuilds the
query string using PHP conventions. Numbers become strings, booleans become
`'1'` or `'0'`, and null values are omitted. Dots and spaces in parameter
names can become underscores. Use `tags[]=a&tags[]=b` for repeated values.

## Test your own modules

Replace the example class with your autoloadable module class. Supply each
module under its own valid Community identifier, such as `app.weather`.
Add other modules to the same array to exercise their routes together.
Use `services` to provide dependencies such as a local substitute for an API client.

For [automatic controller discovery](https://github.com/Lakamark/nomad-relay-core/blob/v0.1.0-alpha.4/docs/architecture/controller-discovery.md),
declare `#[DiscoverControllers]` on your module and place autoloadable
controllers directly in its sibling `Controller/` directory. Avoid registering
the same controller routes manually.

## Check failure responses

- For a 404, check the module identifier, route path and controller location.
- For a 405, inspect `$response->getHeaderLine('Allow')` and the route methods.
- If module construction fails, check the service definitions and Composer autoloading.

[Request methods](README.md) · [Generate a module](../commands/make-module.md)
