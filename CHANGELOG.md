# Changelog

## Unreleased

These changes are being prepared for the first alpha. See the
[versioning policy](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/public-api.md#versioning) before upgrading.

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
