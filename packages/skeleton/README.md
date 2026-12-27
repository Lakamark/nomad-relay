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

## Where to start

- `src/Bootstrap.php` builds the Core container, empty module registry and router.
  Register modules before calling `createRuntime()`.
- `public/index.php` converts the incoming request to PSR-7 and sends the response.
- `bin/console` connects the Core inspection commands and Toolkit diagnostics
  to the same route configuration as HTTP.
- `tests/smoke.php` checks the JSON response, routing errors and console output.

From the monorepo root, run `composer install:skeleton` and
`composer check:skeleton`. The lock file pins published dependencies.
Changes to sibling packages do not automatically affect this application.
