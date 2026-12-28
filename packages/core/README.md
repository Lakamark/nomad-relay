# NomadRelay Core

*Give existing devices a second life.*

[![Core CI on main](https://github.com/Lakamark/nomad-relay-core/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Lakamark/nomad-relay-core/actions/workflows/ci.yml)
[![Packagist](https://poser.pugx.org/lakamark/nomad-relay-core/v/unstable)](https://packagist.org/packages/lakamark/nomad-relay-core)
[![Downloads](https://poser.pugx.org/lakamark/nomad-relay-core/downloads)](https://packagist.org/packages/lakamark/nomad-relay-core)
![PHP](https://img.shields.io/badge/PHP-%5E8.4.1-777BB4)
[![MIT](https://img.shields.io/badge/license-MIT-blue)](LICENSE)
![Alpha](https://img.shields.io/badge/status-alpha-orange)
![PHPStan](https://img.shields.io/badge/PHPStan-level%20max-345995)

> [!WARNING]
> **NomadRelay Core is in alpha.** We do not recommend using it in production.
> Public APIs and configuration may change without backward compatibility.

Build a modular PHP backend for a local dashboard. A module can expose HTTP
routes, use application services through constructor injection and run
initialization code when the kernel boots. Console commands can use the
same service definitions independently of HTTP.

Your application chooses the entry points, enabled modules, configuration
and storage. You can start with a single PHP file and no database.

[Installation](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/installation.md) · [Public API](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/public-api.md) · [Troubleshooting](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/troubleshooting.md)

## Install with Composer

Use PHP `^8.4.1` and Composer. From your application directory, install
[NomadRelay Core on Packagist](https://packagist.org/packages/lakamark/nomad-relay-core).

```sh
composer require lakamark/nomad-relay-core:0.1.0-alpha.9
```

The exact version selects this alpha release without changing your project's
minimum stability. Commit your application's `composer.lock` to reproduce
the installation.

## Try a route

Save this as `hello.php` beside `composer.json`. It sends a request in the
same PHP process, so you can inspect the response without a web server.

```php
<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require __DIR__ . '/vendor/autoload.php';

$container = new ContainerFactory()->create();
$application = $container->get(ApplicationFactory::class)->create(
    registry: $container->get(ModuleRegistry::class),
    applicationRoutes: [
        new RouteDefinition(
            name: 'app.status',
            path: '/status',
            methods: ['GET'],
            handler: static fn (Request $request): Response => new Response('Ready'),
        ),
    ],
);

$request = $container->get(ServerRequestFactoryInterface::class)
    ->createServerRequest('GET', '/status');

$response = $application->handle($request);
printf("%d %s\n", $response->getStatusCode(), (string) $response->getBody());
```

Run `php hello.php`. Expect `200 Ready`. Change the path in the request to
`/missing` to see a 404. In a web application, the host creates the incoming
PSR-7 request and emits the returned response.

## Build an application

[Create a separate Composer project](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/getting-started.md) and expose one
greeting service through a module and a console command.

| Task | Start here |
| --- | --- |
| Bind an interface, configure a scalar or replace the default logger | [Container](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/container.md) |
| Validate application settings and inject configuration into services | [Application configuration](docs/architecture/configuration.md) |
| Choose which modules run and in what order | [Modules](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/modules.md) |
| Run a check against the application router | [Application diagnostics](docs/architecture/diagnostics.md) |
| Find conflicting routes and identify their owners | [Route diagnostics](docs/architecture/route-diagnostics.md) |
| Define routes, read parameters and generate paths | [Routing](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/routing.md) |
| Add middleware and trace errors | [HTTP](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/http.md) |
| Register commands or create a file | [Console](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/console.md) · [Generation](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/generator.md) |
| Reject ambiguous local timestamps | [Date and time](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/datetime.md) |
| Assemble an application using environment settings, modules and services | [Application bridge](docs/architecture/application-bridge.md) |

PHP-DI provides the default PSR-11 container. Applications with an existing
container can [assemble the HTTP application directly](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/application.md).
Core supplies no database connection, migration runner or environment loader.
See [application responsibilities](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/persistence.md).

## NomadRelay ecosystem

Core works independently. Companion projects extend Core.

| Project | Status | Role |
| --- | --- | --- |
| Core | Implemented | Modular PHP runtime, HTTP routing and console infrastructure |
| Toolkit | In development | Module generation and development tools |
| Skeleton | Planned | Starter application with a shared bootstrap and configurable defaults |

See the [ecosystem guide](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/ecosystem.md) for the proposed dependencies
and how administration tools would work in production.

## Develop Core

Run `composer install` with development dependencies, then `composer check`.
The [testing guide](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/testing.md) covers focused checks and the
[consumer lab](https://github.com/Lakamark/nomad-relay-core/blob/main/scripts/README.md).

[Documentation](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/README.md) · [Contributing](https://github.com/Lakamark/nomad-relay-core/blob/main/CONTRIBUTING.md) · [MIT license](LICENSE)

[Versioning](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/public-api.md#versioning) · [Changelog](https://github.com/Lakamark/nomad-relay-core/blob/main/CHANGELOG.md) · [Security policy](https://github.com/Lakamark/nomad-relay-core/blob/main/SECURITY.md)

The documentation links above follow the main branch on GitHub. For a
revision-specific guide, open the source tree at the commit you installed.
