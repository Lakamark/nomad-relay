# Package distribution

NomadRelay uses a central development repository and independent
package distribution repositories.

This document describes the distribution model, the Git operations
validated during migration and the intended publication workflow.

Automated publication is planned and is not yet implemented.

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

The intended publication process separates development from
package distribution.

```mermaid
flowchart TD
    A["Monorepo contribution"] --> B["Quality checks"]
    B --> C["Development branch merge"]
    C --> D["Select package for release"]
    D --> E["Extract package history"]
    E --> F["Verify distribution contents"]
    F --> G["Distribution pull request"]
    G --> H["Review and merge"]
    H --> I["Create release tag"]
    I --> J["Publish release"]
    J --> K["Verify Composer installation"]
```

Packages are selected for publication independently.

A change to one package does not require publication of unrelated
packages.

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

## Local distribution tools

The distribution tools under `scripts/distribution/` provide package
extraction, integrity verification and synchronization inspection
from the development monorepo.

These tools operate independently of the distributed packages and
are not part of their public APIs.

### Components

| Component | Responsibility |
|---|---|
| `DistributionPackage` | Immutable package distribution configuration. |
| `GitRepository` | Git operations, reference resolution and repository inspection. |
| `GitTransportPolicy` | Restriction of permitted Git fetch transports. |
| `PackageExtractor` | Subtree extraction and integrity verification. |
| `DistributionComparator` | Comparison of Git tree identifiers. |
| `DistributionInspector` | Local and remote synchronization inspection. |
| `DistributionStatus` | Enumeration of synchronization outcomes. |
| `DistributionStatusCommand` | Argument validation, inspection coordination and command output. |

### Package configuration

Package definitions are declared in
`scripts/distribution/config/packages.php`.

Each configuration entry associates a package identifier with an
immutable `DistributionPackage` instance containing:

- The repository-relative subtree prefix.
- The remote distribution repository.
- The target distribution branch.

Package identifiers are resolved from the injected configuration.

Adding a package does not require modifying the command's
argument validation or inspection logic.

### Extraction integrity

`PackageExtractor` resolves the requested source revision to a
commit identifier before extraction.

The extraction process:

1. Resolves the source commit.
2. Resolves the package subtree.
3. Extracts the subtree using Git.
4. Resolves the extracted commit tree.
5. Compares both tree identifiers.

The extracted commit is returned only when the trees match.

Extraction requires a complete Git history and creates local Git
objects without creating a distribution branch.

### Synchronization inspection

`DistributionInspector` supports local and remote inspection.

Both inspection paths require a complete Git history.
Remote inspection validates this requirement before fetching the
distribution branch.

Synchronization is determined in the following order:

1. Resolve both commit identifiers.
2. Determine whether both commits share a common ancestor.
3. Compare their Git tree identifiers.
4. Determine commit ancestry when the trees differ.
5. Return the corresponding distribution status.

| Condition | Status |
|---|---|
| No common ancestor | `Unrelated` |
| Shared history and identical trees | `UpToDate` |
| Distribution is an ancestor of the extracted commit and trees differ | `UpdateAvailable` |
| Extracted commit is an ancestor of the distribution and trees differ | `DistributionAhead` |
| Shared history, different trees and neither commit is an ancestor of the other | `Diverged` |

Identical tree identifiers are sufficient for synchronization only
when both commits share a common ancestor.

This accommodates independent merge commits introduced by protected
distribution branches while preventing unrelated histories from
being silently accepted.

### Remote reference isolation

Remote branch inspection fetches the requested branch into a unique
temporary reference under `refs/nomadrelay/fetch/`.

The fetch operation:

- Does not import tags automatically.
- Does not recurse into submodules.
- Does not update `FETCH_HEAD`.
- Ignores configured fetch refspec mappings.
- Does not create a permanent remote.

Temporary reference cleanup is attempted after both successful and
failed operations.

When fetching and cleanup both fail, the original failure is
preserved as the previous exception.

### Git transport policy

`GitTransportPolicy` determines the permitted transports for
distribution fetch operations.

The supported transports are HTTPS, SSH and local file access,
subject to applicable restrictions.

The effective policy considers:

- Supported project transports.
- Git protocol-specific configuration.
- The global Git protocol policy.
- Inherited `GIT_ALLOW_PROTOCOL` restrictions.
- The `GIT_PROTOCOL_FROM_USER` environment variable.

Unknown policy values are rejected.

The resulting transport restrictions are applied to the child Git
process without modifying the parent process environment.

### Command execution

The PHP entry point is located at
`scripts/distribution/status.php`.

`DistributionStatusCommand::forRepository()` assembles the
extraction and inspection components using a shared repository
and comparator.

The command validates the requested package before invoking the
inspection callback.

Standard output and standard error are independently injectable,
allowing command behavior to be tested without external processes.

The command exposes synchronization status without publishing
changes, pushing commits or creating release tags.

See the [development guide](../development/getting-started.md#check-package-distribution-status)
for command usage and exit codes.

### Testing

Run `composer test:unit` to verify isolated component behavior.

Run `composer test:integration` to exercise Git operations against
temporary repositories and validate CLI argument handling using
independent PHP processes.

The integration tests do not require access to production
distribution repositories.

## Automation

Future publication automation should:

- Identify packages selected for publication.
- Compare extracted contents with the distribution repository.
- Validate package contents and dependencies.
- Prepare distribution pull requests.
- Preserve branch and tag protection rules.
- Use narrowly scoped repository permissions.
- Keep publication decisions under maintainer control.

Automation must not silently overwrite distribution history or
bypass required validation.

## Related documentation

- [Monorepo architecture](monorepo.md)
- [Development guide](../development/getting-started.md)
- [Documentation overview](../README.md)
- [Contribution guidelines](../../CONTRIBUTING.md)
- [Security policy](../../SECURITY.md)
