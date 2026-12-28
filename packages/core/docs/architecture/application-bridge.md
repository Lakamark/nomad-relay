# Application bridge

This feature is unreleased.

The application bridge provides an optional way to assemble
a NomadRelay application using environment settings, module
configuration and application-specific services.

`ApplicationBootstrapper` coordinates existing Core components
and returns an `ApplicationRuntime` that can be shared by HTTP
and console entry points.

The bridge does not require NomadRelay Skeleton, NomadRelay Toolkit
or a predefined application directory structure.

Applications that require direct control over container construction,
routing or middleware registration can continue to use
[ApplicationFactory](application.md).

## Responsibilities

The bridge coordinates:

- Environment resolution and validation.
- Application configuration construction.
- Module registry construction.
- Application service registration.
- Dependency injection container construction.
- Application runtime construction.

The application remains responsible for:

- Choosing its project directory.
- Declaring application-specific environment keys.
- Providing module configuration.
- Defining application-specific services.
- Creating HTTP and console entry points.

The bridge does not discover application configuration files,
scan module directories or automatically discover service providers.

## Minimal application

After loading Composer, create an application runtime using
the application root directory.

```php
use NomadRelay\Bridge\ApplicationBootstrapper;

$runtime = new ApplicationBootstrapper()->createRuntime(
    projectDirectory: __DIR__,
);
```

This example assumes the calling file is located in the
application root directory.

The bootstrapper resolves the available environment settings,
creates an empty module registry and constructs the application
using Core service definitions.

No application provider or module configuration is required.

An application without registered routes returns a 404 response
for unmatched HTTP requests.

## Initialization lifecycle

Each call to `createRuntime()` performs the following operations
in order:

1. Resolve environment values through `EnvironmentLoader`.
2. Validate application settings through `ApplicationConfig`.
3. Build the module registry through `ModuleRegistryFactory`.
4. Request service definitions from the optional application provider.
5. Reject attempts to override reserved services.
6. Build the dependency injection container through `ContainerFactory`.
7. Resolve and validate the `ApplicationFactory` instance.
8. Construct and return the application runtime.

Runtime construction leaves the application kernel unbooted.

See [Application lifecycle](application.md#lifecycle-and-failure-boundaries)
for details about module initialization and HTTP request handling.

## Environment configuration

The bridge uses the standard Core environment resolution rules.

```php
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Configuration\EnvironmentKeys;

$runtime = new ApplicationBootstrapper()->createRuntime(
    projectDirectory: __DIR__,
    environmentKeys: new EnvironmentKeys(
        required: ['WEATHER_API_KEY'],
        optional: ['WEATHER_LOCATION'],
    ),
);
```

Environment values are resolved in the following priority order,
from highest to lowest:

1. System environment variables.
2. `.env.local`.
3. `.env`.

Built-in application settings use their Core defaults when
no corresponding value is supplied.

Required application-specific variables are validated before
module configuration and service registration.

A required variable must therefore be available even when
the module that consumes it is disabled.

For settings required only by an enabled module, declare the
variable as optional and validate it in the application provider.

See [Application configuration](configuration.md) for environment
file syntax, key declarations, validation rules and default settings.

### Explicit system environment

Applications can supply system environment values explicitly.

```php
use NomadRelay\Bridge\ApplicationBootstrapper;

$runtime = new ApplicationBootstrapper()->createRuntime(
    projectDirectory: __DIR__,
    systemEnvironment: [
        'APP_NAME' => 'NomadeHome',
        'APP_TIMEZONE' => 'America/Toronto',
    ],
);
```

An explicit array replaces process environment discovery.
An empty array disables discovery while preserving environment
file loading.

This is useful for automated tests and applications that manage
their own environment sources.

## Module configuration

The application supplies module configuration as an associative
array indexed by module identifiers.

```php
use App\Modules\Clock\ClockModule;
use App\Modules\Weather\WeatherModule;
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Modules\ModuleOrigin;

$runtime = new ApplicationBootstrapper()->createRuntime(
    projectDirectory: __DIR__,
    modules: [
        'lakamark.weather' => [
            'class' => WeatherModule::class,
            'origin' => ModuleOrigin::Community,
            'enabled' => true,
        ],
        'lakamark.clock' => [
            'class' => ClockModule::class,
            'origin' => ModuleOrigin::Community,
            'enabled' => false,
        ],
    ],
);
```

This example assumes both module classes are available through
the application's autoloader and implement the Core module contract.

Each module configuration requires three entries.

| Entry | Type | Purpose |
|---|---|---|
| `class` | `class-string` | Module implementation class. |
| `origin` | `ModuleOrigin` | Module origin. |
| `enabled` | `bool` | Initial activation state. |

The bridge validates the configuration structure and delegates
module definition validation to Core.

Module declaration order is preserved.

Disabled modules remain registered and available for inspection.
Their routes are excluded from the application router.

See [Modules](modules.md) for module contracts, identifier rules,
origins and activation behavior.

### External configuration files

Applications may store module declarations in a separate PHP file.

For example, an application can provide `config/modules.php`.

```php
<?php

declare(strict_types=1);

use App\Modules\Weather\WeatherModule;
use NomadRelay\Modules\ModuleOrigin;

return [
    'lakamark.weather' => [
        'class' => WeatherModule::class,
        'origin' => ModuleOrigin::Community,
        'enabled' => true,
    ],
];
```

The application chooses the file location and loads its contents
before calling the bootstrapper.

```php
use NomadRelay\Bridge\ApplicationBootstrapper;

$runtime = new ApplicationBootstrapper()->createRuntime(
    projectDirectory: __DIR__,
    modules: require __DIR__ . '/config/modules.php',
);
```

The configuration file must return an array.

PHP configuration files execute application code and should
only be loaded from trusted locations.

The bridge does not create, modify or persist module
configuration files.

## Read-only module registry

Runtimes created through the bridge expose a `ModuleRegistryView`
through the `modules` property.

```php
$modules = $runtime->modules;

if ($modules !== null && $modules->isEnabled('lakamark.weather')) {
    // The weather module is enabled.
}
```

The view provides the following operations.

| Method | Purpose |
|---|---|
| `find($id)` | Find a registered module definition or return `null`. |
| `isEnabled($id)` | Determine whether a module is enabled. |
| `definitions()` | Return all registered module definitions. |
| `enabledDefinitions()` | Return enabled module definitions. |

Both definition lists preserve registration order.

The view reflects the current state of the underlying registry
without exposing operations that register, unregister, enable
or disable modules.

Applications and providers can inspect module state without
receiving direct access to registry mutation methods.

### Runtime compatibility

The `ApplicationRuntime` constructor accepts an optional module
registry view to preserve compatibility with applications that
construct runtimes directly.

Runtimes constructed without a registry view expose `null`
through the `modules` property.

Runtimes created by `ApplicationFactory` or
`ApplicationBootstrapper` include a registry view, even when
no modules are registered.

## Application providers

An application provider supplies additional service definitions
before the dependency injection container is constructed.

Providers implement `ApplicationProviderInterface` and receive:

- Resolved environment values.
- A read-only view of the application module registry.

### Single provider entry point

The application bridge accepts a single optional application
provider per runtime construction.

Applications that require multiple registration components
may compose them internally through their application provider.

The application remains responsible for organizing, ordering
and combining its service definitions.

Core does not impose a provider hierarchy, automatic discovery
or an additional provider lifecycle.

### Application-specific configuration

Consider a weather module that requires an API key and a location.

The application can represent these settings using a dedicated
configuration object.

```php
<?php

declare(strict_types=1);

namespace App\Configuration;

use SensitiveParameter;

/**
 * Holds the configuration required by the weather service.
 */
final readonly class WeatherConfig
{
    /**
     * Creates an immutable weather configuration.
     */
    public function __construct(
        #[SensitiveParameter]
        private string $apiKey,
        public string $location,
    ) {
    }

    /**
     * Returns the API key used by the weather client.
     */
    public function apiKey(): string
    {
        return $this->apiKey;
    }
}
```

The application owns this configuration object and determines
its validation rules and default values.

Core does not require a specific configuration object structure.

### Registering conditional services

The following provider registers weather configuration only
when the weather module is enabled.

```php
<?php

declare(strict_types=1);

namespace App\Providers;

use App\Configuration\WeatherConfig;
use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Modules\ModuleRegistryView;
use RuntimeException;
use SensitiveParameter;

/**
 * Registers application-specific service definitions.
 */
final readonly class ApplicationServiceProvider implements ApplicationProviderInterface
{
    /**
     * Registers services required by enabled application modules.
     *
     * @param array<string, string> $environment Resolved environment values.
     * @param ModuleRegistryView $modules Read-only module registry view.
     *
     * @return array<string, mixed> Application service definitions.
     *
     * @throws RuntimeException If the weather module is enabled
     *     without a usable API key.
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistryView $modules,
    ): array {
        if (!$modules->isEnabled('lakamark.weather')) {
            return [];
        }

        $apiKey = $environment['WEATHER_API_KEY'] ?? '';

        if (trim($apiKey) === '') {
            throw new RuntimeException(
                'The weather module requires WEATHER_API_KEY.'
            );
        }

        $location = trim($environment['WEATHER_LOCATION'] ?? '');

        return [
            WeatherConfig::class => new WeatherConfig(
                apiKey: $apiKey,
                location: $location !== '' ? $location : 'Quebec',
            ),
        ];
    }
}
```

The provider applies the following application-specific rules.

| Condition | Behavior |
|---|---|
| Weather module disabled | No weather configuration is registered. |
| Weather module enabled without a usable API key | Initialization fails. |
| Location missing or blank | The location defaults to `Quebec`. |
| Location supplied | The configured location is used. |

The exception identifies the missing configuration key without
including its value.

### Supplying environment values

The application can provide local settings through `.env.local`.

```dotenv
WEATHER_API_KEY=replace-with-your-api-key
WEATHER_LOCATION=Montreal
```

Keep local credentials outside version control.

Both variables are declared as optional environment keys because
the provider determines whether the weather module requires them.

### Registering the provider

Supply the provider when constructing the application runtime.

```php
use App\Providers\ApplicationServiceProvider;
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Configuration\EnvironmentKeys;

$runtime = new ApplicationBootstrapper()->createRuntime(
    projectDirectory: __DIR__,
    environmentKeys: new EnvironmentKeys(
        optional: [
            'WEATHER_API_KEY',
            'WEATHER_LOCATION',
        ],
    ),
    modules: require __DIR__ . '/config/modules.php',
    provider: new ApplicationServiceProvider(),
);
```

The bootstrapper invokes the provider during runtime construction
and passes its service definitions to the container factory.

The provider receives environment values that have already been
resolved according to Core precedence rules.

Applications do not need to read environment files again inside
their providers.

### Consuming application services

Services can receive the registered configuration through
constructor injection.

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Configuration\WeatherConfig;

/**
 * Provides weather information for the configured location.
 */
final readonly class WeatherService
{
    /**
     * Receives the application weather configuration.
     */
    public function __construct(
        private WeatherConfig $config,
    ) {
    }

    /**
     * Returns the configured weather location.
     */
    public function location(): string
    {
        return $this->config->location;
    }
}
```

The service depends on its configuration object and remains
independent from environment file loading and module registration.

See [Container](container.md) for dependency resolution,
autowiring and supported service definitions.

### Provider responsibilities

Application providers are responsible for:

- Registering application-specific service definitions.
- Validating application-specific configuration values.
- Applying defaults for optional settings.
- Selecting services according to enabled modules.
- Protecting sensitive configuration values.

Applications can organize their service registration logic
across multiple classes and compose their definitions through
a single application provider.

The bridge does not impose a provider discovery mechanism,
a provider lifecycle or an application directory structure.

## Reserved services

Application providers can supply additional service definitions
and customize supported container bindings.

The bridge reserves `ApplicationConfig::class` to preserve the
application configuration resolved during initialization.

Providers must not register a replacement for this service,
including a `null` definition.

An attempt to override the reserved configuration throws
`ReservedServiceOverrideException` before container construction.

### Application factory validation

The bridge resolves `ApplicationFactory::class` from the
dependency injection container.

The resolved service must be an instance of `ApplicationFactory`.

An incompatible service definition that resolves to another
type causes an `InvalidApplicationFactoryException`.

The bridge performs this validation before requesting the
application runtime.

## Sensitive configuration

Environment values and application providers may contain
sensitive information such as API keys, access tokens
and database credentials.

The bootstrapper marks the following parameters with
`#[SensitiveParameter]`:

- `$systemEnvironment`
- `$provider`

PHP redacts these arguments from the corresponding stack
trace frames when exception arguments are collected.

Bridge exceptions reporting reserved service overrides or
incompatible application factories do not include the supplied
service definition values in their messages.

### Provider implementations

Application providers must explicitly preserve the
`#[SensitiveParameter]` attribute on their environment parameter.

```php
public function register(
    #[SensitiveParameter]
    array $environment,
    ModuleRegistryView $modules,
): array {
    // Register application-specific services.
}
```

Declaring the attribute on the provider interface alone
does not protect the implementing method's arguments.

### Handling credentials

Applications should:

- Keep local credentials outside version control.
- Declare only the environment keys required by the application.
- Pass individual configuration objects to consuming services.
- Avoid including sensitive values in exception messages.
- Avoid logging complete environment arrays or service definitions.
- Protect sensitive parameters in application-specific methods.

Report configuration failures using the affected variable name
without exposing its value.

```php
throw new RuntimeException(
    'The weather module requires WEATHER_API_KEY.'
);
```

The `#[SensitiveParameter]` attribute protects arguments in
stack traces. It does not encrypt values or prevent application
code from accessing, logging or serializing them.

Application providers and module implementations execute
within the application process and must be trusted.

See the PHP documentation for
[SensitiveParameter](https://www.php.net/manual/en/class.sensitiveparameter.php).

## Sharing application configuration across HTTP and console

Applications can centralize runtime construction in a single
bootstrap file shared by their HTTP and console entry points.

This allows both entry points to use the same environment
resolution rules, module configuration and application provider.

### Shared bootstrap file

The following example uses `bootstrap/app.php` as the application's
runtime construction entry point.

```php
<?php

declare(strict_types=1);

use App\Providers\ApplicationServiceProvider;
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Configuration\EnvironmentKeysLoader;

$projectDirectory = dirname(__DIR__);

return new ApplicationBootstrapper()->createRuntime(
    projectDirectory: $projectDirectory,
    environmentKeys: new EnvironmentKeysLoader()->load(
        $projectDirectory . '/config/environment.php'
    ),
    modules: require $projectDirectory . '/config/modules.php',
    provider: new ApplicationServiceProvider(),
);
```

The application controls the location and organization of its
configuration files.

Both entry points load Composer before requiring the shared
bootstrap file.

### HTTP entry point

The HTTP entry point uses the application exposed by the runtime.

```php
$runtime = require dirname(__DIR__) . '/bootstrap/app.php';

$response = $runtime->application->handle($request);
```

The host application remains responsible for creating the PSR-7
server request and emitting the resulting response.

The HTTP application uses the router and enabled modules
resolved during runtime construction.

See [HTTP](http.md) for request handling and middleware behavior.

### Console entry point

The console entry point can register commands using the module
registry view and router exposed by the runtime.

```php
<?php

declare(strict_types=1);

use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;

require dirname(__DIR__) . '/vendor/autoload.php';

$runtime = require dirname(__DIR__) . '/bootstrap/app.php';

$modules = $runtime->modules
    ?? throw new LogicException(
        'The application runtime must expose a module registry view.'
    );

$console = new ConsoleFactory()->create(
    name: 'NomadeHome',
    version: 'dev',
    commands: [
        new ModuleListCommand($modules),
        new RouteListCommand($runtime->router),
    ],
);

exit($console->run());
```

The `module:list` command inspects the registered modules and
their activation states.

The `route:list` command inspects the router constructed for
the HTTP application.

Applications can register additional console commands without
rebuilding the module registry or creating a separate router.

See [Console](console.md) for command registration and execution.

### Runtime consistency

Within a single runtime, HTTP routing and console inspection
use the same application module configuration.

This ensures that:

- Disabled modules remain visible through module inspection.
- Disabled modules do not contribute HTTP routes.
- Route inspection uses the application's actual router.
- Console commands can inspect module state through a read-only view.

HTTP and console entry points executed in separate PHP processes
construct independent runtimes.

Sharing a bootstrap file keeps their initialization logic consistent
without requiring shared process state.

## Runtime isolation

Each invocation of `ApplicationBootstrapper::createRuntime()`
constructs an independent application runtime.

The bootstrapper creates a new module registry and dependency
injection container for each invocation.

Applications can reuse the same bootstrapper instance to construct
runtimes with different environment settings and module configurations.

```php
use NomadRelay\Bridge\ApplicationBootstrapper;

$bootstrapper = new ApplicationBootstrapper();

$home = $bootstrapper->createRuntime(
    projectDirectory: __DIR__,
    systemEnvironment: [
        'APP_NAME' => 'NomadeHome',
    ],
);

$weather = $bootstrapper->createRuntime(
    projectDirectory: __DIR__,
    systemEnvironment: [
        'APP_NAME' => 'WeatherDashboard',
    ],
);
```

Each runtime receives its own resolved application configuration.

Constructing another runtime does not replace the application
configuration previously injected into an existing runtime.

### Isolation boundaries

Runtime isolation applies to the components constructed by
the bootstrapper.

Applications remain responsible for managing resources shared
explicitly across runtime constructions, including:

- Existing service instances supplied by providers.
- Mutable provider state.
- Static properties and global variables.
- External resources such as database connections and files.

Reusing an application provider that returns an existing object
may result in multiple runtimes sharing that object.

Applications requiring independent service instances should
construct them separately for each runtime.

## Initialization failures

The bridge propagates configuration, module and container
exceptions to the calling application.

Applications can handle these failures at their entry points
according to their execution environment.

### Configuration failures

| Exception | Cause |
|---|---|
| `InvalidEnvironmentFileException` | An environment file cannot be read, exceeds the size limit or contains invalid syntax. |
| `InvalidEnvironmentKeyException` | An environment key is invalid. |
| `InvalidConfigurationException` | Application settings or required environment values are invalid. |

### Module failures

| Exception | Cause |
|---|---|
| `InvalidModuleDefinitionException` | A module configuration or definition is invalid. |
| `ReflectionException` | A module class cannot be reflected. |
| `InvalidModuleException` | A resolved module does not implement the required module contract. |

### Service registration and container failures

| Exception | Cause |
|---|---|
| `ReservedServiceOverrideException` | An application provider attempts to replace a reserved service. |
| `InvalidApplicationFactoryException` | The resolved application factory has an incompatible type. |
| `ContainerExceptionInterface` | The container cannot resolve a required service or module. |

Container construction and application-specific providers may
also throw additional exceptions.

The bridge does not convert application-specific exceptions
into a generic initialization exception.

### Handling initialization failures

Runtime construction occurs before the HTTP application is
available to process requests.

Initialization failures must therefore be handled by the host
application when appropriate.

Applications should:

- Return a controlled HTTP error response when initialization fails.
- Return a non-zero exit status for unsuccessful console initialization.
- Avoid exposing exception traces to end users.
- Keep sensitive configuration values out of diagnostic output.

A failed runtime construction does not return a partially
initialized application runtime.

## Related documentation

- [Application assembly and lifecycle](application.md)
- [Application configuration](configuration.md)
- [Dependency injection container](container.md)
- [Modules](modules.md)
- [HTTP](http.md)
- [Routing](routing.md)
- [Console](console.md)
- [Application diagnostics](diagnostics.md)
- [Public API](../public-api.md)
