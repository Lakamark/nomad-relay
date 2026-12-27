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

The application is responsible for:

- Loading environment files.
- Reading system environment variables.
- Resolving configuration precedence.
- Managing application-specific settings and secrets.

Core does not require a `.env` file or a particular environment loader.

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

Avoid exposing environment contents, credentials or sensitive
configuration values in HTTP responses and logs.

## Related documentation

- [Dependency injection container](container.md)
- [Application lifecycle](application.md)
- [Modules](modules.md)
- [Date and time](datetime.md)
- [Public API](../public-api.md)
