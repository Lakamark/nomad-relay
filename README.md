# NomadRelay Core

NomadRelay Core is a lightweight, modular PHP library for building local dashboard applications.

Its goal is to provide a flexible backend foundation for local-first applications, allowing existing devices to display household information and perform simple actions without relying on cloud services.

**Give existing devices a second life.**

## Project status

NomadRelay Core is currently under active development.

The library builds upon the original NomadRelay proof of concept. Components are being progressively integrated, reviewed, and tested to establish a reliable and reusable foundation.

Public APIs, module contracts, and internal architecture may change during development.

## Design principles

- Lightweight and modular architecture.
- Local-first operation.
- Clear separation between the library and consuming applications.
- Extensibility through community modules.
- Independence from frontend technologies.
- Testability and maintainability.
- Minimal unnecessary abstractions.

## Planned capabilities

- Application kernel and module lifecycle.
- Built-in and community module support.
- HTTP routing and middleware.
- Dependency injection.
- Console commands and module scaffolding.
- SQLite persistence and database migrations.
- Built-in modules for system information, user profiles, and date and time.

## Requirements

- PHP 8.4.1 or later in the 8.x series.
- Composer.
- PDO SQLite extension for SQLite persistence.

## Development

Clone the repository and install its dependencies:

```sh
composer install
```

Run the quality checks:

```sh
composer check
```

Individual development commands:

| Command | Description |
|---|---|
| `composer test` | Run the PHPUnit test suite. |
| `composer analyse` | Run PHPStan static analysis. |
| `composer lint` | Check coding standards. |
| `composer fix` | Fix coding standard violations. |
| `composer check` | Run all quality checks. |

## Project architecture

NomadRelay Core provides the reusable PHP backend foundation.

Application configuration, entry points, community modules, local data, and frontend assets belong to the consuming application.

A separate NomadRelay Skeleton project is planned to provide a starting point for building applications with the library.

## License

NomadRelay Core is licensed under the [MIT License](LICENSE).
