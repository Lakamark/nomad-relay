# NomadRelay Core

NomadRelay Core is a lightweight, modular PHP library for building local dashboard applications.

Its goal is to provide a flexible backend foundation for local-first applications, allowing existing devices to display
household information and perform simple actions without relying on cloud services.

**Give existing devices a second life.**

## Project status

NomadRelay Core is currently under active development.

The library builds upon the original NomadRelay proof of concept. Components are being progressively integrated,
reviewed, and tested to establish a reliable and reusable foundation.

Public APIs, module contracts, and internal architecture may change during development.

## Project vision

NomadRelay Core provides reusable PHP infrastructure without imposing a specific application structure, frontend
technology, or dependency injection container implementation.

The official NomadRelay Skeleton is intended to provide a starting point for building applications with the Core.
Developers remain free to build their own applications using the public PHP API without relying on the official
Skeleton.

```mermaid
flowchart TD
    Official[Official NomadRelay Skeleton - planned] --> Core[NomadRelay Core]
    Custom[Custom application] --> Core
    Core --> Application[Application infrastructure]
    Core --> Modules[Module system]
    Core --> HTTP[HTTP infrastructure]
    Core --> Routing[Routing]
    Core --> Console[Console infrastructure]
    Core --> Generator[Generation infrastructure]
```

## Design principles

- Lightweight and modular architecture.
- Local-first operation.
- Clear separation between the library and consuming applications.
- Extensibility through community modules.
- Independence from frontend technologies.
- Explicit dependency injection.
- Interoperability through established PHP standards.
- Testability and maintainability.
- Minimal unnecessary abstractions.

## Implemented capabilities

### Application infrastructure

- Application kernel and module lifecycle management.
- Built-in and community module definitions.
- Module registration, activation, and loading.
- PSR-11 container interoperability.
- Public application assembly through `ApplicationFactory`.
- Explicit and automatic kernel booting.

### HTTP infrastructure

- PSR-7 HTTP message interoperability.
- PSR-15 middleware and request handlers.
- PSR-17 HTTP message factory integration.
- Symfony HttpFoundation message conversion.
- Ordered middleware pipeline.
- Single-use downstream delegation.
- Built-in and community middleware definitions.
- Community middleware validation.
- Request identifier generation and correlation.
- Independent HTTP error boundaries.
- PSR-3 error reporting.

### Routing

- Application and module route collection.
- Attribute-based HTTP module routing.
- Route identifier and conflict validation.
- Dynamic route parameters.
- URI generation.
- HTTP request dispatching.
- HTTP 404 and 405 responses.

### Console infrastructure

- Public console application assembly through `ConsoleFactory`.
- Native Symfony commands, custom commands, and aliases.
- Lazy command loading through `CommandLoaderInterface`.
- PSR-11 interoperability through Symfony `ContainerCommandLoader`.
- Validation of declared names and detectable command conflicts.
- Built-in `module:list` command for inspecting registered modules.
- Built-in `route:list` command for inspecting validated route definitions.
- Built-in `make:module` command for generating Community module scaffolding.

### Generation infrastructure

- Exclusive file creation without overwriting existing files.
- Automatic creation of destination directories.
- Community module scaffolding using Twig templates.
- Module name, namespace, and destination directory validation.
- Explicit destination and template configuration.
- Reusable generators independent of the console infrastructure.

## Planned capabilities

The following capabilities are planned but are not yet provided as complete public infrastructure:

- Additional built-in console commands.
- SQLite persistence infrastructure.
- Database migration management.
- Module-specific database migrations.
- Built-in modules for system information, user profiles, and date and time.
- Official NomadRelay Skeleton.

Future capabilities will be introduced progressively as their requirements and public contracts are established.

## Project architecture

NomadRelay Core provides the reusable PHP backend foundation.

```mermaid
flowchart TD
    Consumer[Consuming application] --> Factory[ApplicationFactory]
    Consumer --> ConsoleFactory
    subgraph Core[NomadRelay Core]
        ConsoleFactory --> Console[Symfony Console Application]
        Console --> Validator[ValidatingCommandLoader - optional]
        Factory --> App[Application]
        Factory --> Loader[ModuleLoader]
        Factory --> Router[Router]
        Factory --> Pipeline[HttpPipeline]
        App --> Kernel[Kernel]
        App --> Pipeline
        Kernel --> Loader
        Loader --> Modules[Module instances]
        Router --> Modules
        Pipeline --> Handler[RouterRequestHandler]
        Handler --> Router
    end
```

The Core is responsible for reusable application infrastructure, component composition, lifecycle management, and
extension contracts.

Application configuration, entry points, community module selection, local data, and frontend assets belong to the
consuming application.

The Core does not require the official Skeleton.

## Application assembly

`ApplicationFactory` provides the standard mechanism for assembling a NomadRelay application.

The following example assumes an existing PSR-11 container and uses Nyholm PSR-7 factories.

```php
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleRegistry;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;

/** @var ContainerInterface $container */

$httpFactory = new Psr17Factory();

$factory = new ApplicationFactory(
    moduleLoaderFactory: new ModuleLoaderFactory($container),
    responseFactory: $httpFactory,
    streamFactory: $httpFactory,
    uploadedFileFactory: $httpFactory,
    serverRequestFactory: $httpFactory,
);

$application = $factory->create(
    registry: new ModuleRegistry(),
);
```

The application is assembled without booting its kernel.

The kernel can be booted explicitly:

```php
$application->boot();
```

Alternatively, the standard HTTP pipeline automatically boots the kernel when required.

```php
$request = $httpFactory->createServerRequest('GET', '/');
$response = $application->handle($request);
```

This example uses an empty module registry and does not register application routes. The request therefore produces an
HTTP 404 response.

The consuming application remains responsible for constructing its container, registering modules and routes, obtaining
incoming HTTP requests, and emitting responses.

See the [application architecture documentation](docs/architecture/application.md) for additional details.

## Standard HTTP pipeline

Applications assembled through `ApplicationFactory` use the following middleware composition:

```mermaid
flowchart TD
    App[Application] --> Pipeline[HttpPipeline]
    Pipeline --> Outer[Outer ErrorMiddleware]
    Outer --> ID[RequestIdMiddleware]
    ID --> Inner[Inner ErrorMiddleware]
    Inner --> Boot[KernelBootMiddleware]
    Boot --> Community[Community middleware - optional]
    Community --> Handler[RouterRequestHandler]
    Handler --> Router[Router]
```

Community middleware executes in its supplied order after the built-in middleware.

Middleware validation and single-use delegation provide execution safeguards but do not constitute a security sandbox.

See the [HTTP infrastructure documentation](docs/architecture/http.md) for execution guarantees and limitations.

## Console assembly

`ConsoleFactory` assembles a native Symfony Console application independently of the HTTP application and kernel.

```php
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Modules\ModuleRegistry;

use NomadRelay\Routing\Router;

$registry = new ModuleRegistry();
$router = new Router(modules: []);

$console = (new ConsoleFactory())->create(
    name: 'NomadRelay',
    version: '0.1.0',
    commands: [
        new ModuleListCommand(registry: $registry),
        new RouteListCommand(router: $router),
    ],
);

$console->run();
```

The consuming project owns the console entry point and execution. Built-in commands are registered explicitly.
The example uses an empty registry and router; `module:list` and `route:list` report that no modules or routes are
registered, respectively. Custom commands and an optional command loader can be supplied during assembly.
See [Console architecture](docs/architecture/console.md) for validation rules and
limitations.

The Core also provides `make:module` for generating Community module
scaffolding. This command requires an explicitly configured
`ModuleGenerator`, destination directory, base namespace, and Twig
template environment.

Generated modules are not automatically registered or enabled.
The consuming application remains responsible for PSR-4 namespace
configuration and module registration.

See [Generator architecture](docs/architecture/generator.md) for
generation contracts, template configuration, and filesystem limitations.

## Requirements

- PHP compatible with the version constraints defined in `composer.json`.
- Composer.
- PHP extensions required by the installed dependencies.

SQLite persistence is a planned capability. The PDO SQLite extension will be required when using SQLite-based
persistence.

## Documentation

Start with the [documentation overview](docs/README.md).

| Document                                                     | Description                                                                |
|--------------------------------------------------------------|----------------------------------------------------------------------------|
| [Architecture overview](docs/architecture/README.md)         | Core architecture and component responsibilities.                          |
| [Application architecture](docs/architecture/application.md) | Application assembly, lifecycle, and dependency consistency.               |
| [HTTP infrastructure](docs/architecture/http.md)             | Middleware, delegation, request correlation, and error handling.           |
| [Routing](docs/architecture/routing.md)                      | Route collection, validation, and request dispatching.                     |
| [Console architecture](docs/architecture/console.md)         | Console assembly, lazy loading, and validation boundaries.                 |
| [Generator architecture](docs/architecture/generator.md)     | File generation, module scaffolding, templates, and filesystem boundaries. |
| [Testing infrastructure](docs/testing.md)                    | Shared test tools, fixtures, assertions, and testing conventions.          |

## Development

Clone the repository and install its dependencies:

```sh
composer install
```

Run the complete quality checks:

```sh
composer check
```

### Development commands

| Command                     | Description                                             |
|-----------------------------|---------------------------------------------------------|
| `composer test`             | Run the complete PHPUnit test suite.                    |
| `composer test:unit`        | Run unit tests.                                         |
| `composer test:integration` | Run integration tests.                                  |
| `composer analyse`          | Run PHPStan static analysis.                            |
| `composer lint`             | Check coding standards.                                 |
| `composer fix`              | Automatically fix supported coding standard violations. |
| `composer check`            | Run all quality checks.                                 |

NomadRelay Core follows an incremental, test-driven development approach.

## Contributing

Contributions that improve reliability, maintainability, interoperability, documentation, and developer experience are
welcome.

Before contributing, read the [contribution guidelines](CONTRIBUTING.md) and familiarize yourself with the project
architecture and testing conventions.

## License

NomadRelay Core is licensed under the [MIT License](LICENSE).
