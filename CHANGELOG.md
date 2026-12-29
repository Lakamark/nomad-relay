# NomadRelay changelog

Each package has its own version history. Follow the package links for
release notes, compatibility changes and upgrade instructions.

| Package | History |
| --- | --- |
| Core | [Application runtime and module contracts](packages/core/CHANGELOG.md) |
| Toolkit | [Generators and diagnostics](packages/toolkit/CHANGELOG.md) |
| Skeleton | [Starter application and CLI](packages/skeleton/CHANGELOG.md) |

## 2026-12-29

- Registered Skeleton in `nomade-dist.json` for independent distribution
  alongside Core and Toolkit.
- Published [Skeleton 0.1.0-alpha.1](https://github.com/Lakamark/nomad-relay-skeleton/releases/tag/v0.1.0-alpha.1)
  as a Composer project. Its lock file includes Core 0.1.0-alpha.9 and
  Toolkit 0.1.0-alpha.2.

For maintainers, see [Preparing a package release](docs/release-preparation.md).
