# Package distribution

NomadRelay uses a central development repository and independent
package distribution repositories.

Development takes place in the monorepo. Each package can be
distributed independently while preserving its own Git history,
Composer identity and release lifecycle.

Git-based package distribution is delegated to
[NomadeDist](https://github.com/Lakamark/nomade-dist),
a standalone command-line application.

NomadeDist operates independently of the PHP runtime and package
implementation. Distribution operations are explicitly initiated
by maintainers.

This document describes the distribution architecture,
history preservation, publication workflow and migration guarantees.

## Distribution objectives

- Preserve independent Composer installation.
- Maintain existing package names and release history.
- Support independent package versioning.
- Preserve the original Git history during migration.
- Avoid force pushes and unnecessary history rewriting.
- Maintain compatibility with protected branches.
- Verify package contents before publication.

## Repository responsibilities

### Development repository

The monorepo is the primary location for development.

Contributors implement changes, maintain documentation and run
quality checks within the monorepo.

A single contribution may affect multiple packages.

### Distribution repositories

Distribution repositories provide independently installable
packages with their own Git history, tags and releases.

Each distribution contains the extracted contents of its package
directory at the repository root.

The intended workflow keeps package development centralized in
the monorepo to prevent independent changes from diverging.

## Package extraction

NomadRelay uses Git subtree operations to extract package-specific
history from the monorepo.

For example, the Core package can be extracted from the repository
root using:

```sh
git subtree split --prefix=packages/core
```

The command returns the commit identifier of the extracted history.

A local branch can also be created for inspection.

```sh
git subtree split --prefix=packages/core --branch=distribution/core
```

The extracted package contains the files belonging to its directory
without the original monorepo directory prefix.

Unrelated changes outside the package directory are excluded from
the extracted history.

Extraction operates on committed content.

## History preservation

Existing repositories are imported into the monorepo with their
complete reachable Git history.

The initial Core migration used `git subtree add` without the
`--squash` option.

The original release commit remains accessible from the monorepo
history.

An extraction performed immediately after the import reproduced
the original Core commit identifier and Git tree.

Subsequent package changes produce new package-specific commits.

A commit that affects multiple packages may produce a separate
extracted commit in each affected distribution.

## Reproducibility

Repeated subtree extractions using the same repository history,
prefix and extraction options should produce the same commit
identifier.

Changes to extraction options or previously published history
require careful review.

Distribution automation should use consistent extraction parameters
and have access to the complete required Git history.

## Publication workflow

Package development and distribution follow separate lifecycles.

A contribution is reviewed, tested and merged into the monorepo
before maintainers select a package for publication.

```mermaid
flowchart TD
    A["Monorepo contribution"] --> B["Quality checks"]
    B --> C["Review and merge"]
    C --> D["Inspect package distribution"]
    D --> E{"Update available?"}
    E -->|No| F["Stop or review distribution state"]
    E -->|Yes| G["Prepare package locally"]
    G --> H["Review prepared commit"]
    H --> I["Simulate publication"]
    I --> J{"Publication approved?"}
    J -->|No| K["Preserve or discard preparation"]
    J -->|Yes| L["Push prepared commit"]
    L --> M["Verify remote branch"]
    M --> N{"Expected commit confirmed?"}
    N -->|No| O["Preserve preparation and investigate"]
    N -->|Yes| P["Clean up preparation"]
    P --> Q["Validate independent installation"]
```

Packages are selected for publication independently.

A change to one package does not require publication of unrelated
packages.

NomadeDist publishes a prepared commit directly to the configured
distribution branch when the destination permits the operation.

Repository permissions and branch protection rules remain
authoritative. If a destination requires pull requests, maintainers
must use a compatible review workflow.

Package versioning, release tags and release publication remain
separate maintainer responsibilities.

## Branch protection and merge history

A distribution repository may contain merge commits introduced
through pull requests.

These merge commits may be absent from subsequent subtree
extractions.

As a result, the extracted history and the distribution branch
may diverge even when their file contents are compatible.

Local migration experiments demonstrated that successive
merge commits can preserve both histories without introducing
content conflicts in the tested scenarios.

Before merging a distribution update:

- Review the proposed package changes.
- Verify the common Git ancestry.
- Check for unexpected distribution-specific changes.
- Resolve any conflicts explicitly.
- Verify that the resulting Git tree matches the extracted package.
- Run the package quality checks.

Do not overwrite published history to resolve divergence.

Squash and rebase merge strategies require separate compatibility
evaluation before use in distribution repositories.

## Distribution integrity

Git commit identifiers and Git tree identifiers serve different
purposes.

A commit identifier represents a commit and its history.

A tree identifier represents the versioned directory contents,
including file names, modes and object references.

Two commits can have different identifiers while referencing
identical Git trees.

When validating a distribution merge, compare the resulting tree
with the extracted package tree.

For example, when both references are available locally:

```sh
git diff --exit-code distribution/core main
```

An exit code of zero indicates that Git detected no differences
between the two versioned trees.

Perform this comparison in the distribution repository or in a
dedicated validation environment where `main` represents the
distribution branch.

## Distribution archives

Each package owns its distribution exclusions through its own
`.gitattributes` configuration.

Development files may be excluded from release archives using
the `export-ignore` attribute.

A distribution archive must contain all files required for
independent runtime operation.

Typical distribution contents include:

- Production source code.
- Required runtime templates and resources.
- Composer package metadata.
- License information.
- Package documentation intended for distribution.

Archive validation should compare extracted files and their
contents.

Archive metadata, timestamps and commit references may differ
between otherwise equivalent distributions.

### Toolkit archive contents

A Git clone of Toolkit includes the tests, documentation, development
configuration and public `composer.lock`. Use a clone to run the test
suite with the locked development dependencies.

When Git builds an archive, it applies the `export-ignore` rules in
`packages/toolkit/.gitattributes`. The ZIP contains `composer.json`,
`LICENSE`, `README.md` and all tracked files under `src/` and `templates/`.
The module generator needs the Twig templates at runtime. The public
lock file stays in Git so contributors can reproduce the development
installation.

If Toolkit needs another runtime directory, update the archive test
and review the export rules together. See
[Validate the Toolkit archive](../development/getting-started.md#validate-the-toolkit-archive).

## Consumer validation

Package validation should include installation in an independent
Composer project.

Consumer testing should verify:

- Dependency resolution.
- Installation without development dependencies.
- Optimized autoloading.
- Required runtime resources.
- Public API behavior.
- Platform requirements.
- Dependency security advisories.

Consumer applications must not rely on the monorepo directory
structure or its development dependencies.

## Migration reference

The initial Core migration used the following published release.

| Property | Reference |
| --- | --- |
| Package | `lakamark/nomad-relay-core` |
| Version | `v0.1.0-alpha.2` |
| Original commit | `56dc14fbdccce1fc0a57f62de7213693b494ad78` |
| Original tree | `b6c0cf64d90e5d35cc49e779ef5eac381f4ea51b` |
| Original reachable commits | 98 |
| Monorepo import commit | `b34f3b571cfa2aab516d413e6052075d4e220b01` |

The migration laboratory verified that the published Core package
and the experimental distribution contained 64 files with matching
relative paths and SHA-256 hashes.

The experimental consumer installation also reproduced the expected
HTTP responses for existing and missing routes.

These results establish a historical migration reference.
Future releases may contain different files and commit counts.

## Distribution tooling

NomadRelay uses NomadeDist to manage Git-based package distribution.

The distribution tool is maintained independently of the
NomadRelay monorepo and its PHP packages.

This separation provides the following benefits.

- Independent development and release lifecycles.
- No distribution-specific PHP runtime dependencies.
- Consistent Git operations across supported platforms.
- Reusable distribution workflows for independently maintained packages.
- Separation between application development and repository publication.

### Package configuration

Distribution mappings are declared in
[`nomade-dist.json`](../../nomade-dist.json) at the monorepo root.

Each package definition contains three properties.

| Property | Responsibility |
| --- | --- |
| `prefix` | Repository-relative package directory |
| `remote` | Destination Git repository |
| `branch` | Destination distribution branch |

The current Core mapping is shown below.

```json
{
  "packages": {
    "core": {
      "prefix": "packages/core",
      "remote": "https://github.com/Lakamark/nomad-relay-core.git",
      "branch": "main"
    }
  }
}
```

Distribution configuration is versioned alongside the monorepo.

Credentials, access tokens and machine-specific authentication
settings must remain outside this configuration.

Review destination changes before merging them.

### Distribution commands

Run distribution commands from the monorepo root.

| Command | Responsibility |
| --- | --- |
| `nomade-dist doctor` | Verify the local distribution environment |
| `nomade-dist list` | List packages and local preparations |
| `nomade-dist status core` | Inspect the Core distribution |
| `nomade-dist status --all` | Inspect all configured distributions |
| `nomade-dist prepare core` | Prepare an eligible update locally |
| `nomade-dist publish core --dry-run` | Validate publication without pushing |
| `nomade-dist publish core` | Confirm and publish a prepared update |
| `nomade-dist discard core` | Remove a local preparation |

See the [development guide](../development/getting-started.md#check-package-distribution-status)
for environment requirements and inspection results.

### Extraction and caching

NomadeDist extracts package history from committed monorepo content.

Uncommitted changes are excluded from extraction.

A persistent local Git reference cache allows previously computed
extractions to be reused when the source revision and extraction
parameters match.

Cache references are local implementation details.
They must not be published as distribution branches or release tags.

### Synchronization inspection

Distribution inspection compares the extracted package with the
configured remote branch.

The comparison considers commit ancestry and Git tree identity.

A package may have identical contents while its commit history
differs from the remote distribution.

An available update must satisfy the publication eligibility
checks before it can be prepared.

Diverged or unrelated histories require maintainer review.

### Local preparation

Preparation records the exact extracted commit and the observed
remote destination state using local Git references.

```sh
nomade-dist prepare core
```

A successful preparation does not modify the remote repository.

Review the prepared commit before publication.

```sh
git show --stat refs/nomadrelay/prepared/core
```

NomadeDist preserves existing preparations until they are
successfully published or explicitly discarded.

Do not manually modify preparation references or their associated
metadata during normal operation.

### Publication verification

Simulate publication before authorizing a remote update.

```sh
nomade-dist publish core --dry-run
```

Review the destination repository, branch and prepared commit.

When publication is authorized, run the interactive command.

```sh
nomade-dist publish core
```

NomadeDist validates the preparation, checks the expected remote
branch tip and verifies the resulting remote commit after pushing.

Successful verification allows the local preparation to be removed.

Publication does not automatically create release tags or GitHub
releases.

### Failure recovery

A failed or interrupted publication may leave the remote branch
in an uncertain state.

Inspect the distribution and the prepared commit before retrying.

```sh
nomade-dist status core --verbose
git rev-parse --verify refs/nomadrelay/prepared/core
```

Compare full commit identifiers when verifying publication.

If a preparation is no longer required, remove it explicitly
after reviewing its contents.

```sh
nomade-dist discard core
```

Discarding a preparation removes its local references without
modifying the remote branch.

Never automatically retry a failed push, discard a preparation
or overwrite published history as a recovery shortcut.

See the [NomadeDist recovery documentation](https://github.com/Lakamark/nomade-dist/blob/v0.1.0-alpha.2/docs/publish.md#results-and-recovery)
for detailed recovery procedures.

## Continuous integration and automation

The monorepo quality workflow validates package development,
dependency requirements and independent consumer compatibility.

Distribution tooling is tested and maintained in the NomadeDist
repository.

The current monorepo CI workflow does not publish packages or
require access to distribution repositories for publication.

Future publication automation must preserve the following safeguards.

- Explicit package selection.
- Validation of the committed package contents.
- Verification of the expected remote branch tip.
- Repository ownership and publication permissions.
- Branch and tag protection rules.
- Narrowly scoped credentials.
- Recovery procedures for interrupted or uncertain publications.

Publication decisions remain under maintainer control.

## Related documentation

- [Monorepo architecture](monorepo.md)
- [Development guide](../development/getting-started.md)
- [Documentation overview](../README.md)
- [Contribution guidelines](../../CONTRIBUTING.md)
- [Security policy](../../SECURITY.md)
