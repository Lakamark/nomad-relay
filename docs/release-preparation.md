# Prepare a package release

Run the command from the monorepo root on your release branch. Start with a
clean working tree so you can distinguish release edits from unrelated work.
The command edits local Markdown only. Git operations, NomadeDist, releases
and Packagist updates remain separate.

## Preview and apply

```sh
composer release:prepare core 0.1.0-alpha.6 -- --dry-run
composer release:prepare core 0.1.0-alpha.6
git diff --check
git diff -- packages/core
composer check:monorepo
```

Use the separator `--` to forward options through Composer. For a scheduled
release, pass the same explicit date to both invocations. Without a date the
script uses the current calendar day in America/Toronto.

```sh
php scripts/release/prepare.php core 0.1.0-alpha.6 --date=2026-12-27 --dry-run
php scripts/release/prepare.php core 0.1.0-alpha.6 --date=2026-12-27
```

The direct entry point needs PHP 8.4.1 or later in the PHP 8 series and works
without installing dependencies. Run `php scripts/release/prepare.php --help`
for syntax. Supply the version without a Git tag prefix. Supported formats are
`X.Y.Z` and `X.Y.Z-{alpha|beta|rc}.N` with positive prerelease numbers.

## Changelog contract

Create `packages/<package>/CHANGELOG.md` with a single pending section
above all published versions. For a first release, a minimal example is

```markdown
# Changelog

## Unreleased

### Added

- Describe a change that affects users.
```

The script replaces that heading with `## X.Y.Z - YYYY-MM-DD` and preserves
the rest of the document, including mixed line endings. Add a new pending
section when you start the next cycle. An empty section, category headings
alone or fenced examples alone do not supply release notes. The reader
supports this project's Markdown conventions, including fenced examples.
Use plain second-level release headings with optional dates. Versions must
be unique and descending. The target must be newer than the latest entry.
Review the actual tags separately since validation uses local history only.

## Documentation scope

- Core updates installation commands in the README and three guides, the
  expected Composer output and the public API version example. In
  `docs/public-api.md` and `docs/architecture/configuration.md`, end a
  Markdown heading with ` (unreleased)` to insert a version note below it.
  A level-one heading introduces an API guide. Other levels receive an
  “Available since” note. Start a line with `This feature is unreleased.`
  to publish the feature version while keeping the rest of the line.
  These markers are optional and repeatable. Fenced examples and historical
  notes are preserved. Documents without changes are omitted from the plan.
- Toolkit updates its own installation example and version constraint.
  The Core constraint remains unchanged.
- Skeleton and first releases update the changelog only. Create a changelog
  before preparing Skeleton. Review any installation examples manually.

`DocumentationUpdater` holds explicit references. A missing, ambiguous or
unexpected reference stops preparation. Update the rules and fixtures when
the documentation changes. Check any other historical notes, compatibility
claims, badges and root documentation manually, especially across channels.

## Failure and recovery

Preview reports affected paths and changed lines without writing package files.
Applying recalculates the plan and stages files beside their originals. The
script checks the original bytes again before each replacement and attempts
to restore previous writes on failure. This is not a transaction across files.
Avoid concurrent edits. If interrupted or rollback fails, inspect `git status`
and `git diff` before retrying. Keep any unrelated local work.

Run the focused checks with the Toolkit development dependencies installed.

```sh
composer test:monorepo:unit -- --filter ChangelogPreparerTest
composer test:monorepo:integration -- --filter ReleasePreparerTest
```
