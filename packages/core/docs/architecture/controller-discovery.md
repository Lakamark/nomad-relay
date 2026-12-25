# Discover HTTP controllers

NomadRelay Core provides opt-in controller discovery for HTTP modules.

Applications can organize HTTP handlers into separate controller classes
without manually registering each controller in the module.

Controller discovery is available directly through Core. Neither Toolkit
nor Skeleton is required.

## Directory structure

The following example uses an application namespace mapped through
Composer PSR-4 autoloading.

```text
src/
└── Modules/
    └── Weather/
        ├── WeatherModule.php
        ├── Controller/
        │   ├── ForecastController.php
        │   └── HistoryController.php
        └── Service/
            └── WeatherService.php
```

Configure the application namespace in `composer.json`.

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

Regenerate the Composer autoloader after changing the configuration.

```shell
composer dump-autoload
```

## Enable controller discovery

Declare the `DiscoverControllers` attribute on the module class.

### WeatherModule.php

```php
<?php

declare(strict_types=1);

namespace App\Modules\Weather;

use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Modules\AbstractHttpModule;

/**
 * Provides weather-related HTTP endpoints.
 */
#[DiscoverControllers]
final class WeatherModule extends AbstractHttpModule
{
}
```

The attribute accepts no arguments and must appear only once.

Modules without this attribute retain their existing routing behavior.

The module must also be registered and enabled in the application
[ModuleRegistry](modules.md).

## Create a controller

Controllers are ordinary PHP classes. They do not require a base class
or a controller-specific interface.

Declare HTTP routes using the `Route` attribute.

### Controller/ForecastController.php

```php
<?php

declare(strict_types=1);

namespace App\Modules\Weather\Controller;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides weather forecast endpoints.
 */
final readonly class ForecastController
{
    /**
     * Returns the available forecasts.
     */
    #[Route(
        name: 'weather.forecast.index',
        path: '/api/weather/forecast',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([]);
    }
}
```

The controller follows the same handler signature rules as
[attribute-based module routes](routing.md#handler-and-discovery-rules).

## Inject application services

Core resolves discovered controllers through the application's
PSR-11 container.

The default PHP-DI container supports constructor injection and
application-defined service registrations.

### Service/WeatherService.php

```php
<?php

declare(strict_types=1);

namespace App\Modules\Weather\Service;

/**
 * Provides weather information for a configured location.
 */
final readonly class WeatherService
{
    public function __construct(
        private string $location,
    ) {
    }

    /**
     * Returns the configured location.
     */
    public function location(): string
    {
        return $this->location;
    }
}
```

### Controller/HistoryController.php

```php
<?php

declare(strict_types=1);

namespace App\Modules\Weather\Controller;

use App\Modules\Weather\Service\WeatherService;
use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides historical weather endpoints.
 */
final readonly class HistoryController
{
    public function __construct(
        private WeatherService $weatherService,
    ) {
    }

    /**
     * Returns the configured weather location.
     */
    #[Route(
        name: 'weather.history.index',
        path: '/api/weather/history',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([
            'location' => $this->weatherService->location(),
        ]);
    }
}
```

## Register and enable the module

Configure application services and register the module during
application bootstrap.

```php
<?php

declare(strict_types=1);

use App\Modules\Weather\Service\WeatherService;
use App\Modules\Weather\WeatherModule;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;

require __DIR__ . '/vendor/autoload.php';

$container = new ContainerFactory()->create([
    WeatherService::class => new WeatherService('Montreal'),
]);

$registry = ModuleRegistry::fromDefinitions(
    definitions: [
        new ModuleDefinition(
            id: 'app.weather',
            moduleClass: WeatherModule::class,
            origin: ModuleOrigin::Community,
        ),
    ],
    enabledModuleIds: ['app.weather'],
);

$factory = $container->get(ApplicationFactory::class);

$application = $factory->create($registry);
```

The application can now process requests through its standard
[HTTP pipeline](http.md).

## Available routes

The example exposes the following endpoints.

| Method | Path | Route name |
| --- | --- | --- |
| GET | `/api/weather/forecast` | `weather.forecast.index` |
| GET | `/api/weather/history` | `weather.history.index` |

A GET request to `/api/weather/history` returns an HTTP 200 response.

```json
{
    "location": "Montreal"
}
```

## Discovery rules

Controller discovery follows these conventions.

- The module must be enabled in the application registry.
- The module class must explicitly declare `#[DiscoverControllers]`.
- Controllers reside in the `Controller` directory beside the module file.
- Controller filenames must end with `Controller.php`.
- Controller namespaces must match the module namespace followed by `Controller`.
- Controller classes must be autoloadable and instantiable.
- Controllers are sorted by their fully qualified class names.
- Only direct children of the controller directory are considered.
- Symbolic controller files and directories are excluded.
- Windows controller directory junctions are excluded on supported environments.

A missing controller directory produces no discovered routes.

Classes that cannot be found or instantiated through reflection are
excluded from discovery. Dependencies of eligible controllers must
still be resolvable through the application container.

Discovery does not instantiate controllers or inspect route attributes.
These responsibilities belong to the controller resolver and the
attribute route reader.

## Manual and discovered routes

Modules can continue to declare their own routes alongside discovered
controller routes.

Avoid manually registering a controller route that Core already discovers.

The router validates the combined route definitions.

| Condition | Exception |
| --- | --- |
| Duplicate route name | `DuplicateRouteNameException` |
| Equivalent paths with overlapping methods | `ConflictingRouteException` |
| Invalid route handler signature | `InvalidRouteHandlerException` |
| Incompatible controller instance | `InvalidControllerException` |
| Invalid discovery attribute declaration | `InvalidControllerDiscoveryAttributeError` |

See [routing](routing.md) for matching and conflict validation rules.

## Discovery attribute validation

The `DiscoverControllers` attribute is a marker attribute.

It must be declared directly on the module class, accepts no arguments
and cannot be repeated.

Invalid declarations raise `InvalidControllerDiscoveryAttributeError`
when controller routes are collected.

Attribute validation occurs before filesystem discovery and controller
resolution.

The original PHP error remains available through `getPrevious()`.

Modules without the attribute are ignored without scanning their
controller directories or resolving controller dependencies.

## Discovery lifecycle

Controller discovery is deferred until the controller route collection
is first consumed.

Successfully collected controller routes are retained for the lifetime
of that collection. Subsequent route requests reuse the collected
definitions.

Each application created through the default application factory
receives its own controller route collection.

Applications running in long-lived processes should recreate the
application when controller discovery needs to reflect filesystem
changes.

The collection retains routes in memory only. It does not write a
persistent cache to disk.

If route collection fails, partially collected controller routes are
discarded. A subsequent collection request can retry discovery.

Controller instances retained by route handlers may live for the
lifetime of the application. Avoid storing request-specific state
in controller properties.

## Existing modules

Controller discovery is optional.

Existing modules can continue using explicit route definitions,
module-level route attributes or manually injected controllers.

Before enabling automatic discovery on an existing module, review
its current route registrations and remove overlapping declarations.

## Related documentation

- [Register modules](modules.md)
- [Configure the container](container.md)
- [Define and match routes](routing.md)
- [Create an application](application.md)
- [Inspect routes from the console](console.md)
