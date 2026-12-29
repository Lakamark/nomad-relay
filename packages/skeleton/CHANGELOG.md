# Changelog

## Unreleased

### Added

- Documented the first alpha release and the Composer installation command.

## 0.1.0-alpha.1 - 2026-12-29

First public alpha of [NomadRelay Skeleton](https://github.com/Lakamark/nomad-relay-skeleton/releases/tag/v0.1.0-alpha.1).
Requires PHP 8.4.1 or later in the PHP 8.x series and Composer 2.
The lock file includes Core 0.1.0-alpha.9 and Toolkit 0.1.0-alpha.2.

### Added

- Start HTTP requests and console commands with a shared application
  bootstrap. The built-in status module serves `GET /api/status`.
- Register modules in `config/modules.php`, inspect their activation state
  and choose explicit routes or controller discovery through attributes.
- Declare required and optional environment keys, override settings with
  local files or system variables and register application services through
  [ApplicationServiceProvider](src/Providers/ApplicationServiceProvider.php).
- Use `php relay` to inspect modules and routes, diagnose route conflicts
  and run custom commands registered in `config/console.php`.
- Generate modules and controllers with `make:module` and `make:controller`.
  Preview destinations with `--dry-run`. Existing files are protected
  against overwrites.
- Report handled environment configuration failures on standard error
  with exit code 1 in the CLI. HTTP returns a generic 500 response with
  `no-store` and logs the exception class on the server.
- Run application tests, static analysis and coding standard checks with
  `composer check`. See the [getting started guide](README.md) for examples.
