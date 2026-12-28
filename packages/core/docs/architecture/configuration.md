# Application configuration

These APIs are available starting with Core `v0.1.0-alpha.6`.

NomadRelay Core provides an immutable, typed application configuration
through `ApplicationConfig`.

Applications supply environment values and Core validates them before
making the configuration available through the dependency injection
container.

## Responsibilities

Core handles:

- Default application settings.
- Environment name validation.
- Boolean normalization.
- Production debug protection.
- Timezone validation.
- Locale normalization.
- Configuration injection.

The application chooses its configuration source. It may supply an array
directly or call the optional Core loader at startup. Creating a container
alone does not read files. Applications manage their own secrets.

## Loading environment files

This feature is available starting with Core `v0.1.0-alpha.7`. Pass the project root containing the files.
For example, in a bootstrap script at the project root:

```php
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;

$keys = new EnvironmentKeys(
    required: ['WEATHER_API_KEY'],
    optional: ['WEATHER_REGION'],
);

$values = (new EnvironmentLoader($keys))->load(__DIR__);
$config = ApplicationConfig::fromEnvironment($values);
```

The five built-in names are `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_TIMEZONE`
and `APP_LOCALE`. They use application defaults when absent. Register extra
keys as lists of uppercase names starting with a letter and containing only
ASCII letters, digits and underscores. Duplicates within a list collapse.
Redeclaring a built-in name or using a name in both lists is invalid.

The loader reads optional `.env` and `.env.local` files independently.
It ignores `.env.example`. Keep real credentials out of version control.
From highest to lowest priority, the sources are:

1. Registered process variables or an explicit array of strings.
2. `.env.local`.
3. `.env`.

Passing `systemEnvironment: []` disables process discovery. Omitting that
argument uses `getenv($name, true)` for registered names. Unknown system keys
are ignored. Unknown assignments in either file are rejected even when
another source would override them. The loader does not populate globals.

### Loading key declarations from a PHP file

This feature is available starting with Core `v0.1.0-alpha.8`.

Applications may keep their environment key declarations in a dedicated
PHP configuration file using `EnvironmentKeysLoader`.

This allows applications to organize their configuration independently
from their bootstrap code.

The application determines the configuration file location. Core does
not enforce a directory structure or automatically discover PHP
configuration files.

For example, an application may provide `config/environment.php`:

```php
<?php

declare(strict_types=1);

use NomadRelay\Configuration\EnvironmentKeys;

return new EnvironmentKeys(
    required: [
        'WEATHER_API_KEY',
    ],
    optional: [
        'WEATHER_REGION',
    ],
);
```

The application can load these declarations during bootstrap:

```php
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\EnvironmentKeysLoader;
use NomadRelay\Configuration\EnvironmentLoader;

$keys = (new EnvironmentKeysLoader())->load(
    __DIR__ . '/config/environment.php'
);

$values = (new EnvironmentLoader($keys))->load(__DIR__);

$config = ApplicationConfig::fromEnvironment($values);
```

Each component has a separate responsibility:

- `EnvironmentKeysLoader` loads declarations from a PHP configuration file.
- `EnvironmentKeys` validates and stores registered variable names.
- `EnvironmentLoader` resolves environment values according to source priority.
- `ApplicationConfig` validates and normalizes built-in application settings.

Application-specific values remain available in `$values` for their
owning services.

Applications without custom declarations may return an empty collection:

```php
return new EnvironmentKeys();
```

The PHP configuration file is optional when declarations are constructed
directly. When explicitly loaded, the supplied path must reference an
existing regular file that can be opened for reading.

#### Configuration execution

The loader resolves the configuration file to its canonical local
filesystem path before execution. This prevents PHP's `include_path`
from redirecting relative configuration paths to another file.

Configuration files must resolve to a local filesystem path.

The configuration file is executed on each call to
`EnvironmentKeysLoader::load()`.

Configuration execution takes place in an isolated local variable scope.
The included file does not implicitly inherit the loader instance or its
local variables.

The loader restores the previous PHP error handler before executing the
configuration file. Exceptions thrown by configuration code propagate
to the caller.

#### Trusted configuration files

PHP configuration files contain executable code.

Applications must control the configuration path and file contents.
Never derive the configuration path directly from request parameters
or other untrusted input.

Local variable isolation does not provide a security sandbox.
Configuration files retain access to PHP functions, global state and
other capabilities available to the application.

Keep credentials and environment-specific values outside version-controlled
PHP configuration files.

#### Loading failures

`EnvironmentKeysLoader` throws
`NomadRelay\Exception\Configuration\EnvironmentKeysLoadException` when:

- The supplied path does not reference an existing regular file.
- The file cannot be opened during the preliminary readability check.
- The configuration file does not return an `EnvironmentKeys` instance.

Invalid key declarations continue to raise `InvalidEnvironmentKeyException`.

The preliminary readability check and PHP configuration execution are
separate operations. If the file becomes unavailable between these
operations, native PHP warnings or errors may occur.

### File format and interpolation

Use UTF-8 without null bytes and write assignments without spaces around
`=`. Each file can contain up to 131072 raw bytes (128 KiB), including
comments and line endings. The loader checks size before encoding and syntax.

```dotenv
APP_LOCALE=fr_CA
APP_NAME="Dashboard-${APP_LOCALE}"
WEATHER_REGION=${REGION:-QC}
```

References use only earlier assignments in the same file. Replacing
`APP_LOCALE` through another source does not recompute `APP_NAME`.
Both `$NAME` and `${NAME}` expand once. Single quotes preserve literal
text. Use `${NAME:-default}` for an absent or empty value. Nested
expressions, first-assignment self-references and forward references fail.
Reassignments can refer to the previous value of the same name.

An absent reference without a fallback contributes an empty string.
After precedence is applied, a required key must be present, nonblank
and free of unresolved components, including indirect ones. For example,
`WEATHER_API_KEY=prefix-${MISSING}` fails unless a higher-priority source
supplies a complete value. An explicitly empty earlier assignment is
defined. Optional and built-in keys retain the expanded text.

Each assignment allows up to 256 interpolation markers and 65536 resolved
bytes. All assignments in a file share a 1048576-byte resolved budget,
including overwritten values.

### Failures

- `InvalidEnvironmentFileException` reports read, encoding, size, syntax,
  reference order and expansion failures.
- `InvalidEnvironmentKeyException` reports invalid registrations and
  unknown file assignments.
- `InvalidConfigurationException` reports missing, blank or incomplete
  required settings.

Pass only the settings a service needs to its constructor. Avoid logging
the array returned by the loader.

## Default configuration

```php
use NomadRelay\Configuration\ApplicationConfig;

$config = ApplicationConfig::fromEnvironment([]);
```

Missing variables use the following defaults.

| Variable | Default | PHP type |
|---|---|---|
| `APP_NAME` | `NomadRelay` | `string` |
| `APP_ENV` | `production` | `Environment` |
| `APP_DEBUG` | `false` | `bool` |
| `APP_TIMEZONE` | `America/Toronto` | `DateTimeZone` |
| `APP_LOCALE` | `en` | `string` |

Explicitly supplied invalid values raise an
`InvalidConfigurationException`.

## Creating a configuration

```php
use NomadRelay\Configuration\ApplicationConfig;

$config = ApplicationConfig::fromEnvironment([
    'APP_NAME' => 'NomadeHome',
    'APP_ENV' => 'local',
    'APP_DEBUG' => 'true',
    'APP_TIMEZONE' => 'America/Toronto',
    'APP_LOCALE' => 'fr-CA',
]);
```

The resulting configuration exposes typed, read-only properties.

```php
$config->name;                // NomadeHome
$config->environment->value;  // local
$config->debug;               // true
$config->timezone->getName(); // America/Toronto
$config->locale;              // fr_CA
```

## Application name

`APP_NAME` must contain at least one non-whitespace character.

Surrounding whitespace is removed. Internal spaces and accented
characters are preserved.

## Application environment

`APP_ENV` is represented by the `Environment` enum.

| Value | Enum case |
|---|---|
| `local` | `Environment::Local` |
| `development` | `Environment::Development` |
| `testing` | `Environment::Testing` |
| `staging` | `Environment::Staging` |
| `production` | `Environment::Production` |

Environment names are case-insensitive. Surrounding whitespace
is removed before validation.

Unsupported environments and abbreviations such as `dev`, `prod`
and `test` are rejected.

```php
use NomadRelay\Configuration\Environment;

if ($config->environment === Environment::Production) {
    // Apply production-specific application behavior.
}
```

## Debug mode

`APP_DEBUG` accepts the following values.

| Result | Accepted values |
|---|---|
| `true` | `true`, `1`, `yes`, `on` |
| `false` | `false`, `0`, `no`, `off` |

Values are case-insensitive and surrounding whitespace is removed.

Empty strings and unsupported values are rejected.

### Production protection

Core rejects configurations that enable debug mode in production.

```php
ApplicationConfig::fromEnvironment([
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'true',
]);
```

This configuration throws an `InvalidConfigurationException`.

The same protection applies when `APP_ENV` is omitted because
the default environment is production.

Applications remain responsible for configuring PHP error reporting,
exception rendering and logging appropriately.

## Timezone

`APP_TIMEZONE` must be an identifier returned by
`DateTimeZone::listIdentifiers()`.

Examples include:

- `America/Toronto`
- `America/New_York`
- `Europe/Paris`
- `Asia/Tokyo`
- `UTC`

Fixed UTC offsets and unsupported abbreviations are rejected.

```php
use DateTimeImmutable;

$now = new DateTimeImmutable('now', $config->timezone);
```

Creating the configuration does not change PHP's global timezone.

## Locale

`APP_LOCALE` accepts a two-letter language code and an optional
two-letter region code.

| Input | Normalized value |
|---|---|
| `en` | `en` |
| `FR` | `fr` |
| `fr-CA` | `fr_CA` |
| `en_us` | `en_US` |
| `pt-BR` | `pt_BR` |

Core validates the identifier format.

Applications remain responsible for checking translation availability
and supported languages.

## Dependency injection

The default Core container provides an application configuration
using the built-in defaults.

```php
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Container\ContainerFactory;

$container = new ContainerFactory()->create();

$config = $container->get(ApplicationConfig::class);
```

Applications can supply their own validated configuration.

```php
$config = ApplicationConfig::fromEnvironment([
    'APP_NAME' => 'NomadeHome',
    'APP_ENV' => 'local',
    'APP_DEBUG' => 'true',
]);

$container = new ContainerFactory()->create([
    ApplicationConfig::class => $config,
]);
```

The same configuration instance is shared within the container.

Separate containers receive independent default configuration instances.

## Using configuration in a service

Services can request the configuration through constructor injection.

```php
<?php

declare(strict_types=1);

namespace App\Service;

use NomadRelay\Configuration\ApplicationConfig;

/**
 * Provides application information to dashboard components.
 */
final readonly class DashboardService
{
    /**
     * Receive the validated application configuration.
     */
    public function __construct(
        private ApplicationConfig $config,
    ) {
    }

    /**
     * Return the configured application name.
     */
    public function applicationName(): string
    {
        return $this->config->name;
    }
}
```

Community modules can receive this service through constructor
injection when resolved by the Core container.

## Application-specific settings

Applications may define additional environment variables for
their own features.

For example:

```dotenv
DASHBOARD_REFRESH_INTERVAL=30
WEATHER_PROVIDER=local
```

These variables do not become properties of `ApplicationConfig`.

Create dedicated configuration objects for application-specific
settings, validate their values and register them in the container.

This keeps application extensions independent of Core's configuration
contract.

## Invalid configuration

Invalid settings raise
`NomadRelay\Exception\Configuration\InvalidConfigurationException`.

Applications should validate configuration during startup and stop
initialization when required settings are invalid.

When PHP captures exception arguments, `ApplicationConfig` marks the
environment array and individual settings as sensitive. This includes
custom keys passed to `fromEnvironment()` alongside built-in settings.

This protection applies to the arguments of the annotated methods.
Application code that forwards settings should also mark sensitive
parameters with `#[\SensitiveParameter]`. Avoid logging environment
arrays, configuration objects or the contents of environment files.

## Related documentation

- [Dependency injection container](container.md)
- [Application lifecycle](application.md)
- [Modules](modules.md)
- [Date and time](datetime.md)
- [Public API](../public-api.md)
- [Application bridge](application-bridge.md)
