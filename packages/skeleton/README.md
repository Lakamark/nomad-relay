# NomadRelay Skeleton

A minimal application built on the published Core and Toolkit alpha packages.
It requires PHP 8.4.1 or later in the PHP 8.x series and Composer 2.
No sibling checkout, database or configuration file is required.

## Run locally

From this directory, run the following commands.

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

## Configure modules

Edit `config/modules.php` to register a module under its unique `vendor.module`
identifier. Each entry specifies an autoloadable module class, its
`ModuleOrigin` and a boolean `enabled` flag. Entries are registered in file order.
Use `ModuleOrigin::Community` for application extensions. Classes must
implement `ModuleInterface` and can provide routes via `RoutesProviderInterface`.

The built-in `nomadrelay.status` module owns the `app.status` route. Set its
`enabled` flag to `false` to keep it visible as disabled in `module:list`
while removing its route from `route:list` and returning HTTP 404 for
`GET /api/status`. Use a PHP boolean, never the string `'false'`.

## Where to start

- `src/Bootstrap.php` builds the Core container, module registry and router.
- `src/Modules/BuiltIn/StatusModule.php` declares the status endpoint.
- `public/index.php` converts the incoming request to PSR-7 and sends the response.
- `bin/console` connects the Core inspection commands and Toolkit diagnostics
  to the same route configuration as HTTP.
- `tests/Unit/` contains isolated unit testing examples.
- `tests/Integration/` demonstrates HTTP application testing.
- `tests/Fixtures/` contains supporting classes used by the examples.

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

The example uses an empty module configuration to remain independent
of your registered application modules.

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
and stop execution.

```php
dump($application);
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
