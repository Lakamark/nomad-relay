# Public API and extension points

Core is under active development. This guide identifies the entry points
to use in application code and the integration details to leave to Core.
It makes no version-to-version compatibility guarantee for pre-release builds.

## Versioning

Core uses the format `MAJOR.MINOR.PATCH` with a pre-release suffix for
evaluation builds. The first published tag was `v0.1.0-alpha.1`. Subsequent
alpha builds for the same target increment the suffix, for example
`v0.1.0-alpha.9`. A branch name can move as commits land.

Until the first stable release, review the [changelog](../CHANGELOG.md)
for breaking changes even when only the alpha number changes. After
`1.0.0`, major versions indicate incompatible changes to the public API,
minor versions add compatible features and patch versions provide
compatible fixes. Internal classes are outside this guarantee.

### Before a stable release

Treat alpha releases as evaluation builds. Public entry points can change
between alphas. Pin the revision used for integration testing, review the
diff before upgrading and rerun the consumer tests that exercise your
application. An internal class can change even if PHP permits direct access.

## Extend Core

| Goal | Contract | What your code supplies |
| --- | --- | --- |
| Initialize a module | [ModuleInterface](../src/Contracts/Module/ModuleInterface.php) | A public `load(): void` method |
| Supply registration origins | [RouteRegistrationsProviderInterface](../src/Contracts/Routing/RouteRegistrationsProviderInterface.php) | Repeatable registrations in the same order as `routes()` |
| Provide routes explicitly | [RoutesProviderInterface](../src/Contracts/Routing/RoutesProviderInterface.php) | A repeatable `routes(): iterable` producing `RouteDefinition` objects |
| Discover routes from attributes | [AbstractHttpModule](../src/Modules/AbstractHttpModule.php) and [Route](../src/Attribute/Routing/Route.php) | Public handlers with the [required signature](architecture/routing.md) |
| Discover HTTP controllers automatically | [DiscoverControllers](../src/Attribute/Routing/DiscoverControllers.php) and [Route](../src/Attribute/Routing/Route.php) | An enabled module and eligible controller classes following the [discovery conventions](architecture/controller-discovery.md) |
| Add middleware | PSR-15 `MiddlewareInterface` | A community [middleware definition](architecture/http.md) |
| Replace a default service | PSR-3 logger or one of the four [PSR-17 factory bindings](architecture/container.md) | A compatible instance or PHP-DI definition |
| Register a command | Symfony Console `Command` or `CommandLoaderInterface` | A named command or loader with declared names and aliases |

A route provider that participates in the module lifecycle also implements
`ModuleInterface`. Extending `AbstractHttpModule` satisfies both contracts.

## Application configuration

Available since `v0.1.0-alpha.6`.

Applications can create an immutable configuration from an explicit
array of environment values using `ApplicationConfig::fromEnvironment()`.

| Type | Purpose |
| --- | --- |
| `NomadRelay\Configuration\ApplicationConfig` | Expose validated application settings |
| `NomadRelay\Configuration\Environment` | Represent supported application environments |
| `NomadRelay\Exception\Configuration\InvalidConfigurationException` | Report invalid application settings |

The default container provides a shared configuration instance.
Applications may supply their own validated instance through
`ContainerFactory::create()`.

### Optional environment loading

Available since `v0.1.0-alpha.7`.

The host application can call `Configuration\EnvironmentLoader::load()` with
a project directory and an optional system array. Register additional keys
with `Configuration\EnvironmentKeys`. Both names are relative to `NomadRelay`.

The loader reports file and key failures with `InvalidEnvironmentFileException`
and `InvalidEnvironmentKeyException` in `NomadRelay\Exception\Configuration`.
The parser is internal. Applications should depend on the loader.

See [loading environment files](architecture/configuration.md#loading-environment-files).

### Loading environment key declarations

This feature is available starting with Core `v0.1.0-alpha.8`.

Applications may load environment key declarations from a trusted
PHP configuration file.

| Type | Purpose |
| --- | --- |
| `NomadRelay\Configuration\EnvironmentKeysLoader` | Load environment key declarations from a PHP configuration file |
| `NomadRelay\Exception\Configuration\EnvironmentKeysLoadException` | Report configuration file loading and return type failures |

`EnvironmentKeysLoader::load(string $configurationFile)` returns an
`EnvironmentKeys` instance that can be passed directly to the
`EnvironmentLoader` constructor.

The application determines the configuration file path and remains
responsible for its contents.

The loader executes configuration files in an isolated local variable
scope. Configuration files must contain trusted PHP code.

Invalid key declarations raise `InvalidEnvironmentKeyException`.
Exceptions originating from the configuration file propagate to the
caller.

Applications should depend on the public `load()` method and the
documented exception types. Internal file access and execution
mechanisms may change between releases.

See [loading key declarations from a PHP file](architecture/configuration.md#loading-key-declarations-from-a-php-file).

## Application bridge

This feature is available starting with Core `v0.1.0-alpha.9`.

All names are relative to `NomadRelay`.

- Call `Bridge\ApplicationBootstrapper::createRuntime()` with a project
  directory and optional environment values, key declarations, module
  configuration and a single application provider.
- Implement `Contracts\Bridge\ApplicationProviderInterface::register()`
  to return service definitions using the resolved environment and a
  read-only `Modules\ModuleRegistryView`.
- Inspect the registry through `find()`, `isEnabled()`, `definitions()`
  and `enabledDefinitions()`.
- Pass a `Modules\ModuleRegistry` or `Modules\ModuleRegistryView` to
  `Console\Command\BuiltIn\ModuleListCommand`.

The bridge and `Application\ApplicationFactory` populate the readonly
`Application\ApplicationRuntime::$modules` property. Direct construction
with only the application and router remains supported and leaves
`$modules` set to `null`.

The bridge reserves `Configuration\ApplicationConfig::class`. A provider
that defines this service, even as `null`, triggers
`Exception\Bridge\ReservedServiceOverrideException`. If the container
returns an incompatible application factory, the bridge throws
`Exception\Bridge\InvalidApplicationFactoryException`.

See [Application bridge](architecture/application-bridge.md) for examples.

## Application diagnostics

Available since `v0.1.0-alpha.5`. All names are relative to `NomadRelay`.

- Implement `Contracts\Diagnostic\DiagnosticInterface::inspect()` to return
  an iterable of `Diagnostic\DiagnosticResult` objects.
- Read `Diagnostic\DiagnosticSeverity` from each result. Invalid input raises
  `Exception\Diagnostic\InvalidDiagnosticCodeException` or
  `Exception\Diagnostic\InvalidDiagnosticMessageException`.
- Use `Application\ApplicationFactory::createRuntime()` to obtain an
  `Application\ApplicationRuntime` with public readonly `application` and
  `router` references.
- Pass the runtime router to `Routing\Diagnostic\RouteConflictDiagnostic`.

See [Application diagnostics](architecture/diagnostics.md) for examples and
failure handling.

## Route diagnostics

Use `Router::diagnoseRoutes()` for configured routes or
`Routing\Diagnostic\RouteConflictDetector::detect()` for an iterable of
definitions and registrations. Both return a list of `RouteConflict`
objects classified by `RouteConflictType` in the same diagnostic namespace.
Each side can have its own optional `Routing\RouteOrigin`.

Use `Routing\RouteRegistration` to associate a definition with an origin.
Inspect `Routing\RouteOriginType` to distinguish application, module and
controller registrations. See [Route diagnostics](architecture/route-diagnostics.md)
for examples and limitations.

## Automatic controller discovery

Applications can enable automatic controller discovery by declaring
`#[DiscoverControllers]` on a module class.

The application owns the controller implementations, route declarations
and service configuration. Core handles controller discovery, dependency
resolution and route collection through its default application factory.

Controllers can use constructor injection without extending a framework
base class or implementing a controller-specific interface.

The following types form the application-facing discovery API.

| Type | Purpose |
| --- | --- |
| `NomadRelay\Attribute\Routing\DiscoverControllers` | Enable controller discovery on a module |
| `NomadRelay\Attribute\Routing\Route` | Declare an HTTP route on a controller method |
| `NomadRelay\Exception\Routing\InvalidControllerException` | Report an incompatible controller instance |
| `NomadRelay\Exception\Routing\InvalidControllerDiscoveryAttributeError` | Report an invalid discovery attribute declaration |

Existing modules retain their routing behavior unless they explicitly
enable controller discovery.

Prefer the default application factory for automatic discovery.
Applications assembling a router manually must supply their own
controller route collection when discovery is required.

See [Discover HTTP controllers](architecture/controller-discovery.md)
for a complete standalone example.

## Assemble an application

Names below are relative to the `NomadRelay` namespace. Use these types at
the application boundary and inject the services each module needs.

| Area | Entry points |
| --- | --- |
| [Container](architecture/container.md) | `Container\ContainerFactory` returns a PSR-11 container |
| [Configuration](architecture/configuration.md) | `Configuration\ApplicationConfig`, `Configuration\Environment` |
| [Application](architecture/application.md) | `Application\ApplicationFactory`, `Application\Application`, `Kernel`, `Kernel\KernelState` |
| [Application bridge](architecture/application-bridge.md) | `Bridge\ApplicationBootstrapper`, `Contracts\Bridge\ApplicationProviderInterface`, `Modules\ModuleRegistryView` |
| [Modules](architecture/modules.md) | `Modules\ModuleRegistry`, `ModuleDefinition`, `ModuleOrigin`, `ModuleLoaderFactory` and `ModuleLoader` in the same namespace |
| [Routing](architecture/routing.md) | `Routing\Router`, `Routing\RouteDefinition`, `Routing\AttributeRouteReader` |
| [HTTP](architecture/http.md) | `Http\HttpPipeline`, `Http\RouterRequestHandler`, `Http\Middleware\MiddlewareDefinition` and `Http\Middleware\MiddlewareOrigin` |
| [Console](architecture/console.md) | `Console\ConsoleFactory` and the commands under `Console\Command\BuiltIn` |
| [File generation](architecture/generator.md) | `Generator\FileGenerator` |
| [Strict parsing](architecture/datetime.md) | `DateTime\StrictDateTimeParser` |

Prefer the default application factory when its middleware order suits the
host. Manual pipelines can compose `ErrorMiddleware`, `RequestIdMiddleware`
and `KernelBootMiddleware` from `NomadRelay\Http\Middleware`.

## Keep implementation details out of application code

An `@internal` annotation signals an implementation detail. PHP visibility
still permits calls from other classes. Check the source of the revision
you install for the exact annotations.

| Implementation detail | Application-facing alternative |
| --- | --- |
| `Bridge\ModuleRegistryFactory` | Pass module configuration to `Bridge\ApplicationBootstrapper::createRuntime()` |
| `CoreServiceDefinitions` | Pass overrides to `ContainerFactory::create()` |
| `ValidatingCommandLoader` | Pass a Symfony loader to `ConsoleFactory::create()` |
| `DefinitionValidator` | Construct a `ModuleDefinition` |
| `RouteConflictScanner`, `RouteConflictRules` | Use `Router::diagnoseRoutes()` or `RouteConflictDetector::detect()` |
| `RouteDefinitionValidator`, `RouteCollectionAdapter` | Use `Router::routes()`, `handle()` or `generateUri()` |
| `MiddlewareRequestHandler`, `SingleUseRequestHandler` | Pass middleware to `HttpPipeline` or `ApplicationFactory` |

The application owns its bootstrap. Files under `tests/` and `scripts/`
are development examples and are excluded from distribution archives.

## Review an upgrade

- Check method signatures including parameter names. For example, callers
  using `create(registry: $registry, applicationRoutes: $routes)` depend
  on both names even when the argument order stays the same.
- Review interface methods, enum cases, public properties and defaults
  used by your application. A new required interface method affects
  existing implementations.
- Handle failures by exception type under `NomadRelay\Exception`. Treat
  diagnostic text as human-readable. For a module boot failure, inspect
  the previous exception on `ModuleLoadException`.
- Run the application's tests against the candidate release. Check module
  activation, HTTP status and headers, command names and exit codes.
  Maintainers can also run the [consumer lab](../scripts/README.md).

[Documentation index](README.md) · [Architecture map](architecture/README.md)
