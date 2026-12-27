# Configure the container

`NomadRelay\Container\ContainerFactory::create()` builds a PSR-11 container
using PHP-DI. Call it once per application bootstrap. Each call builds an
independent container. Passing the same object to two calls shares that
specific object.

## Service defaults

| Entry | Default |
| --- | --- |
| `Psr\Container\ContainerInterface` | The container itself |
| `Psr\Http\Message\ResponseFactoryInterface` | Shared Nyholm `Psr17Factory` |
| `Psr\Http\Message\ServerRequestFactoryInterface` | Same factory |
| `Psr\Http\Message\StreamFactoryInterface` | Same factory |
| `Psr\Http\Message\UploadedFileFactoryInterface` | Same factory |
| `Psr\Log\LoggerInterface` | Shared `Psr\Log\NullLogger` |
| `NomadRelay\Configuration\ApplicationConfig` | Shared immutable configuration using the application defaults |

PHP-DI can autowire concrete classes such as `ModuleRegistry`,
`ModuleLoaderFactory` and `ConsoleFactory`. Bind application interfaces
explicitly. The four HTTP aliases above cover the factories used by Core.
Overriding one interface leaves the other aliases intact.

## Application configuration

The container provides a shared `ApplicationConfig` instance using
the default application settings.

Applications can supply their own validated configuration during
container creation.

```php
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Container\ContainerFactory;

$config = ApplicationConfig::fromEnvironment([
    'APP_NAME' => 'NomadeHome',
    'APP_ENV' => 'local',
    'APP_DEBUG' => 'true',
]);

$container = new ContainerFactory()->create([
    ApplicationConfig::class => $config,
]);
```

Services and modules can request `ApplicationConfig` through
constructor injection.

Each container receives an independent default configuration.
Explicitly supplying the same instance to multiple containers
shares that instance.

See [application configuration](configuration.md) for supported
settings, validation rules and usage examples.


## Supply application definitions

Core registers its definitions first. The application array takes precedence
for matching identifiers. Configure services when constructing the container.
The returned PSR-11 interface exposes `get()` and `has()`.

In the [walkthrough](../getting-started.md), copy the
[example logger](../../scripts/lab/src/Logging/ApplicationLogger.php) to
`src/Logging/ApplicationLogger.php` and replace `bootstrap/container.php` with
the following version.

```php
<?php

declare(strict_types=1);

use App\Logging\ApplicationLogger;
use App\Services\GreetingService;
use NomadRelay\Container\ContainerFactory;
use Psr\Log\LoggerInterface;

use function DI\autowire;
use function DI\get;

require_once dirname(__DIR__) . '/vendor/autoload.php';

return new ContainerFactory()->create([
    LoggerInterface::class => get(ApplicationLogger::class),

    GreetingService::class => autowire()
        ->constructorParameter('applicationName', 'NomadeHome'),
]);
```

`DI\get` points the interface at the same instance PHP-DI resolves by
class name. Core explicitly supplies that logger to `ApplicationFactory`.
The example logger prints to standard output for CLI tests. In a web
application, choose a logger that writes outside the response stream.

```mermaid
flowchart TD
    Factory["Resolve ApplicationFactory"] --> Logger["Resolve LoggerInterface"]
    Logger --> Choice{"Did the application override the alias?"}
    Choice -->|No| Default["Shared NullLogger"]
    Choice -->|Yes, in this example| Custom["Shared ApplicationLogger"]
    Default --> Inject["Inject the logger into ApplicationFactory"]
    Custom --> Inject
    Inject --> Outer["Outer error middleware"]
    Inject --> Inner["Inner error middleware"]
```

| Need | Definition |
| --- | --- |
| Preserve a prebuilt object | `LoggerInterface::class => $logger` |
| Share a service by another identifier | `LoggerInterface::class => DI\get(ApplicationLogger::class)` |
| Supply a scalar | `DI\autowire()->constructorParameter('applicationName', 'NomadeHome')` |
| Defer construction until first lookup | `'app.zone' => DI\factory(static fn () => new DateTimeZone('UTC'))` |

Use the container at the entry point. Inject the service a module needs
through its constructor. A missing binding may surface when the application
factory resolves enabled modules, before any request reaches middleware.

## Integration boundary

`CoreServiceDefinitions` is internal. Use the public factory to keep the
defaults or [assemble with your own PSR-11 container](application.md).
The container does not read an environment file, scan module directories
or boot a kernel. The [logger smoke test](../../scripts/lab/bin/test-logger.php)
shows how to check identity and delivery through the HTTP pipeline.
