# Deploy the application

Use a PHP 8.x runtime at least as recent as 8.4.1 and Composer 2. Check
the PHP version used by your web server as well as the CLI version.
Run `composer check` in a development or CI installation before deployment.

## Install from the lock file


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
`config/console.php`. Review the [security policy](../SECURITY.md) before
deployment.


The optimized autoloader uses the application's `App\` namespace under
`src/`. Keep runtime code independent of PHPUnit, PHPStan, PHP_CodeSniffer
and VarDumper. Generate and review new source files during development.

## Check the deployment

1. Set `APP_ENV=production` and `APP_DEBUG=false` in the deployment environment.
2. Configure the web server to send application requests to
   [public/index.php](../public/index.php). Reserve the PHP built-in
   server for local testing.
3. Run `php relay module:list` and `php relay route:list` in the release directory.
4. With the built-in status module enabled, verify that `GET /api/status`
   returns HTTP 200 with `{"status":"ok"}`. Check external services separately.
   If you disabled this module, use a known route in your application.

## Startup failures


When the bootstrap catches an environment configuration error, the CLI
writes an `[ERROR]` message to standard error and exits with code 1.
Run `php relay module:list` from the application directory to diagnose it.

For the same handled errors, HTTP returns status 500 with `Cache-Control`
including `no-store`. GET returns `{"error":"Internal server error"}` and
HEAD returns no body. Check the PHP error log for `HTTP bootstrap failed`
and the exception class. This handling covers environment configuration
failures caught by the entry points. Other exceptions may behave differently.

If a generated route returns 404, check `php relay module:list` first.
Then check `php relay route:list` and confirm the module uses the routing
style you chose for the controller.


The entry points catch `EnvironmentKeysLoadException`,
`InvalidConfigurationException`, `InvalidEnvironmentFileException` and
`InvalidEnvironmentKeyException` during bootstrap. Keep PHP error display
disabled in production and route logs to a location outside the document
root. After fixing the configuration, repeat the CLI and HTTP checks.
