# NomadRelay Skeleton

A minimal application built on the published Core and Toolkit alpha packages.
It requires PHP 8.4.1 or later in the PHP 8.x series and Composer 2.
The included configuration runs a status endpoint without a database,
a sibling checkout or a local environment file.

## Run locally

Run these commands from the directory containing the Skeleton's
`composer.json` (`packages/skeleton/` in the monorepo).

```sh
composer install
composer test
php bin/console
php bin/console route:list
php bin/console module:list
php bin/console diagnostic:run
php -S 127.0.0.1:8080 -t public
```

Open [the status endpoint](http://127.0.0.1:8080/api/status).
A successful request returns HTTP 200 and `{"status":"ok"}`. This checks
that the application can handle a request. It does not check external services.
Stop the development server with Ctrl+C. Only expose the `public/` directory.

## How the application starts

HTTP and console commands use [bootstrap/app.php](bootstrap/app.php).
It loads the module configuration and environment key declarations, then
passes them and the application provider to the Core `ApplicationBootstrapper`.
Each invocation creates a fresh runtime with an application, a router and
a read-only view of the module registry.

- [public/index.php](public/index.php) converts the HTTP request to PSR-7,
  sends it through the application and emits the response.
- [bin/console](bin/console) loads [bootstrap/console.php](bootstrap/console.php).
  The console uses the runtime's registry for `module:list` and its router
  for `route:list` and the Toolkit's `diagnostic:run`.

Keep both entry points on the same configuration by making changes in
`config/` and the provider. If HTTP and CLI results differ, compare the
environment variables available to the web server and your shell.

## Configure the environment

Keep the supplied [config/environment.php](config/environment.php) and
[config/modules.php](config/modules.php) in place. Both `.env` and
`.env.local` are optional. To try local settings, create `.env.local`
beside `composer.json` with just the values you want to change.

```dotenv
APP_NAME=NomadeHome
APP_ENV=local
APP_LOCALE=fr-CA
```

For each key, the first available source wins.

1. System environment of the PHP process
2. `.env.local`
3. `.env`
4. Core defaults for built-in settings

| Built-in key | Default | Accepted values or example |
| --- | --- | --- |
| `APP_NAME` | `NomadRelay` | A non-empty name such as `NomadeHome` |
| `APP_ENV` | `production` | `local`, `development`, `testing`, `staging`, `production` |
| `APP_DEBUG` | `false` | Use `true` or `false`. Production requires `false`. |
| `APP_TIMEZONE` | `America/Toronto` | A supported timezone such as `UTC` |
| `APP_LOCALE` | `en` | Core normalizes `fr-CA` to `fr_CA` |

See [.env.example](.env.example) for a complete template. Copying every
default into `.env.local` will override matching values in `.env`.
Invalid settings can prevent both HTTP and console startup.

## Configure modules

Edit [config/modules.php](config/modules.php) to register a module under its unique `vendor.module`
identifier. Each entry specifies an autoloadable module class, its
`ModuleOrigin` and a boolean `enabled` flag. Entries are registered in file order.
Use `ModuleOrigin::Community` for application extensions. Classes must
implement `ModuleInterface` and can provide routes via `RoutesProviderInterface`.

The built-in `nomadrelay.status` module owns the `app.status` route. Set its
`enabled` flag to `false` to keep it visible as disabled in `module:list`
while removing its route from `route:list` and returning HTTP 404 for
`GET /api/status`. Use a PHP boolean, never the string `'false'`.

To run without modules, keep the file and return `[]`. The registry will
be empty. To check a change, run `php bin/console module:list` and
`php bin/console route:list` again. The default route is defined in
[StatusModule.php](src/Modules/BuiltIn/StatusModule.php).

## Register application services

The default [ApplicationServiceProvider](src/Providers/ApplicationServiceProvider.php)
returns an empty array. Use its `register()` method to provide services to
your modules. Core calls it with the resolved environment and a read-only
`ModuleRegistryView` before building the container.

For example, to inject a location into a dashboard service, first replace
the return statement in `config/environment.php`. Declare only custom keys.

```php
return new EnvironmentKeys(
    required: [],
    optional: ['DASHBOARD_LOCATION'],
);
```

Set `DASHBOARD_LOCATION=Montreal` in `.env.local`. To make a key mandatory,
move it to `required`. A missing or blank required value stops initialization
even when a module is disabled.

Create `src/DashboardSettings.php` in your application.

```php
<?php

declare(strict_types=1);

namespace App;

/** Supplies the location displayed on the dashboard. */
final readonly class DashboardSettings
{
    public function __construct(public string $location)
    {
    }
}
```

In `ApplicationServiceProvider`, keep the existing method signature and
`#[SensitiveParameter]` attribute. Replace the body of `register()` with
the following code.

```php
$location = trim($environment['DASHBOARD_LOCATION'] ?? '');

return [
    \App\DashboardSettings::class => new \App\DashboardSettings(
        $location === '' ? 'Quebec' : $location,
    ),
];
```

A module can now request `\App\DashboardSettings` in its constructor.
For services used only by a specific module, check
`$modules->isEnabled('example.dashboard')` with your registered identifier
before returning those definitions. Keep module activation in `config/modules.php`.
Core supplies `ApplicationConfig` and rejects attempts to replace it.

See the [Core application bridge guide](https://github.com/Lakamark/nomad-relay-core/blob/v0.1.0-alpha.9/docs/architecture/application-bridge.md)
for conditional services, runtime isolation and initialization failures.

### Working in the monorepo

From the monorepo root, run `composer install:skeleton` and
`composer check:skeleton`. The lock file pins published dependencies.
Changes to sibling packages do not automatically affect this application.

## Development tools

The Skeleton includes development tools to help you build, test and
maintain your application.

| Tool | Purpose |
|------|---------|
| PHPUnit | Unit and integration testing |
| PHPStan | Static analysis at maximum level |
| PHP_CodeSniffer | PSR-12 coding standard enforcement |
| Symfony VarDumper | Inspect variables and objects during development |

Install development dependencies with `composer install`.

### Available commands

| Command | Description |
|---------|-------------|
| `composer test` | Run the PHPUnit test suite |
| `composer analyse` | Run static analysis |
| `composer lint` | Check coding standards |
| `composer lint:fix` | Fix supported coding standard violations |
| `composer audit --locked` | Check locked dependencies for known vulnerabilities |
| `composer check` | Run all application quality checks |

Review changes produced by `composer lint:fix` before committing them.

## Testing your application

The Skeleton includes working examples to help you get started with
automated testing.

Run the complete application test suite.

```sh
composer test
```

### Unit testing

The temperature monitor example demonstrates how to test an isolated
component and verify behavior below, at and above a threshold.

- [Temperature monitor fixture](tests/Fixtures/TemperatureMonitor.php)
- [Unit test example](tests/Unit/TemperatureMonitorTest.php)

Run the unit tests independently.

```sh
php vendor/bin/phpunit tests/Unit
```

### HTTP integration testing

The HTTP integration example demonstrates how to create a PSR-7
request and execute it directly against a NomadRelay application.

It verifies HTTP status codes, response headers and JSON content
without starting a web server.

The example calls the Core bootstrapper directly with an empty module
list, system environment discovery disabled and the test directory as
its project root. This keeps the 404 assertions independent of your
application routes and project-level environment files.

From the monorepo root, `composer check:skeleton` also exercises the
shared bootstrap and the HTTP and console entry points in isolated
workspaces.

- [HTTP integration test](tests/Integration/HttpApplicationTest.php)

Run the integration tests independently.

```sh
php vendor/bin/phpunit tests/Integration
```

### Customizing the test suite

The included examples are intended as learning resources.

You can modify, replace or remove them as your application evolves.
The application runtime does not depend on these examples.

Place your application tests under `tests/` using the `App\Tests`
namespace and the `Test.php` filename suffix.

Keep test fixtures under `tests/Fixtures/` and application code
under `src/`.

## Debugging

Symfony VarDumper is available during development.

Use `dump()` to inspect a variable or `dd()` to inspect a variable
and stop execution. Inside the provider, you can check module activation.

```php
dump($modules->isEnabled('nomadrelay.status'));
```

Remove debugging statements before deployment. Avoid exposing
credentials, personal information or sensitive configuration values.

## Production installation

Install the locked runtime dependencies without development tools.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
```

The application must not depend on development packages at runtime.

Only expose the `public/` directory through your web server.
Keep configuration files, dependencies and application source files
outside the public document root.

## Contributing

See the [contribution guidelines](CONTRIBUTING.md) for development
practices and coding standards.

## Security

See the [security policy](SECURITY.md) for vulnerability reporting
and security recommendations.

## License

NomadRelay Skeleton is distributed under the [MIT License](LICENSE).
