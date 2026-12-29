# NomadRelay Skeleton

Build a modular PHP application with a JSON status endpoint and a command-line
interface. The starter uses the published alpha releases of NomadRelay Core
and Toolkit. You can run it without a database or a local environment file.

## Run locally

Use PHP 8.4.1 or later in the PHP 8.x series and Composer 2. Create a project
from the [published alpha](https://packagist.org/packages/lakamark/nomad-relay-skeleton).

```sh
composer create-project lakamark/nomad-relay-skeleton my-app 0.1.0-alpha.1
cd my-app
```

If you cloned the repository or extracted a source archive, run
`composer install` in the directory containing [composer.json](composer.json)
and [relay](relay). Both installation paths continue with these checks.

```sh
composer check-platform-reqs
php relay route:list
php -S 127.0.0.1:8080 -t public
```

Open [GET /api/status](http://127.0.0.1:8080/api/status). Expect HTTP 200
and `{"status":"ok"}`. This confirms the application can handle a request.
External services are outside the scope of this check.

Keep the server running and use a second terminal in the same directory
for the next steps. Press Ctrl+C in the first terminal to stop the server.

## Build your first HTTP module

### 1. Preview and generate Weather

```sh
php relay make:module Weather --http --attributes --dry-run
php relay make:module Weather --http --attributes
```

The preview renders the templates without writing files or checking write
permissions. The second command creates two files.

- `src/Modules/Weather/WeatherModule.php` enables controller discovery with
  `#[DiscoverControllers]`.
- `src/Modules/Weather/Controller/WeatherController.php` declares
  `GET /api/weather` with a `#[Route]` attribute.

The generators refuse to overwrite existing files. **Generating a module
leaves it unregistered.** Register it before trying its URL.

### 2. Register the module

For a fresh installation, use the following [config/modules.php](config/modules.php).
If you already have other modules, keep their entries and add the Weather
import and the `app.weather` entry.

```php
<?php

declare(strict_types=1);

use App\Modules\BuiltIn\StatusModule;
use App\Modules\Weather\WeatherModule;
use NomadRelay\Modules\ModuleOrigin;

return [
    'nomadrelay.status' => [
        'class' => StatusModule::class,
        'origin' => ModuleOrigin::BuiltIn,
        'enabled' => true,
    ],
    'app.weather' => [
        'class' => WeatherModule::class,
        'origin' => ModuleOrigin::Community,
        'enabled' => true,
    ],
];
```

```sh
php relay module:list
php relay route:list
php relay diagnostic:run
```

Look for `app.weather` marked `enabled` and the route `weather.index`.
Open [GET /api/weather](http://127.0.0.1:8080/api/weather). The generated
controller returns HTTP 200 with an empty JSON array (`[]`).

### 3. Add a forecast endpoint

```sh
php relay make:controller Forecast --module=Weather --attributes --dry-run
php relay make:controller Forecast --module=Weather --attributes
php relay route:list
```

Weather discovers the new `ForecastController` automatically. Look for
`weather.forecast.index` and open
[GET /api/weather/forecast](http://127.0.0.1:8080/api/weather/forecast).
The default response is `[]`. Edit the controller's `index()` method
to return your own data.

For explicit routing, module activation and file collisions, see
[Modules and HTTP routes](docs/modules.md).

## Application guides

| Guide | What you can do |
| --- | --- |
| [Configuration](docs/configuration.md) | Override defaults, declare custom keys and inject services |
| [Console](docs/console.md) | Inspect the application and register a custom command |
| [Modules](docs/modules.md) | Choose a routing style and wire an additional controller |
| [Deployment](docs/deployment.md) | Install production dependencies and diagnose bootstrap failures |

HTTP and CLI share [bootstrap/app.php](bootstrap/app.php). Keep the supplied
configuration files in place. Both `.env` and `.env.local` are optional.
For local overrides, copy only the settings you need from
[.env.example](.env.example) into `.env.local`.

## Test and maintain your application

Install development dependencies with `composer install`. Run `composer check`
for the full set of application checks.

| Command | Purpose |
| --- | --- |
| `composer test` | Run PHPUnit |
| `composer analyse` | Run PHPStan |
| `composer lint` | Check coding standards with PHP_CodeSniffer |
| `composer lint:fix` | Apply supported fixes automatically |
| `composer audit --locked` | Check locked dependencies for known advisories |

Review automated fixes before committing them.

The [unit test](tests/Unit/TemperatureMonitorTest.php) exercises an isolated
[temperature monitor](tests/Fixtures/TemperatureMonitor.php). The
[HTTP integration test](tests/Integration/HttpApplicationTest.php) boots
an application with no modules to test a 404 response independently of
your routes. Add tests for your own endpoints under `tests/` in the
`App\Tests` namespace.

Symfony VarDumper provides `dump()` and `dd()` during development.
Remove debugging calls before deployment.

## Deploy

Install the locked runtime dependencies from the application directory.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
composer audit --locked --no-dev
php relay diagnostic:run
```

Point the web server's document root at `public/`. Keep `APP_DEBUG=false`
in production. The Toolkit generators remain available with `--no-dev`.
Restrict write access to application code and configuration, including
`config/console.php`. Review the [security policy](SECURITY.md) before
deployment.

## Release history

See the [changelog](CHANGELOG.md) for changes by version.

## License

NomadRelay Skeleton is distributed under the [MIT License](LICENSE).
