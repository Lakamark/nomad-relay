# Changelog

## 0.1.0-alpha.3 - 2026-12-22

### Breaking changes

- Move module generation, the `make:module` command and its Twig template
  to Toolkit. Core retains `FileGenerator` and no longer requires Twig.
  See the [migration guide](docs/architecture/generator.md#migrating-module-generation).

### Migration

- Applications that use module generation need Toolkit. Update the command
  and generator imports and point the Twig loader at Toolkit's template directory.
- Applications using Twig directly should declare their own dependency on
  `twig/twig` in Composer.

### Tests

- Improve Windows coverage for symbolic links and resolve temporary directory
  paths before creating test fixtures.

## 0.1.0-alpha.2 - 2026-12-16

This release addresses security vulnerabilities in Symfony dependencies.
No public API changes are introduced.

### Security

- Raise the minimum supported versions of `symfony/http-foundation`,
  `symfony/psr-http-message-bridge` and `symfony/routing` to `8.2.2`
  to address security vulnerabilities affecting earlier releases.

## 0.1.0-alpha.1 - 2026-12-15

This first alpha is intended for evaluation. Public APIs may change.
Review the
[versioning policy](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/public-api.md#versioning) before
upgrading.

### Added

- Register and enable modules, then load them through a PSR-11 container.
- Define HTTP routes with attributes or explicit route definitions and
  process requests through PSR-15 middleware.
- Create a PHP-DI container with overridable HTTP factories and logger.
- Register application console commands and generate module scaffolding.
- Parse dates and times with `StrictDateTimeParser`.

### Changed

- Applications choose their own persistence packages. Projects that used
  Doctrine DBAL or Doctrine Migrations through an earlier Core checkout
  must declare those dependencies directly.
