# Contributing to NomadRelay

Thank you for your interest in contributing to NomadRelay.

NomadRelay aims to provide a lightweight, modular and maintainable
PHP ecosystem for local-first dashboards and self-hosted applications.

Contributions that improve reliability, accessibility, interoperability,
documentation and developer experience are welcome.

## Development principles

- Keep implementations simple and understandable.
- Introduce complexity only when it solves a demonstrated problem.
- Favor composition over inheritance.
- Maintain clear responsibilities between packages.
- Preserve the independence of reusable components.
- Avoid unnecessary dependencies and abstractions.
- Consider resource-constrained environments.
- Maintain compatibility with Windows and Linux.

## Repository organization

NomadRelay uses a monorepo to coordinate development across packages.

Each package maintains its own responsibilities, dependencies and
public API.

Changes affecting multiple packages may be developed together when
they address the same concern.

Avoid introducing implicit dependencies between packages or relying
on files outside a package's distribution.

## Issues and labels

Search existing issues before opening one. Report suspected vulnerabilities
privately through the [security policy](SECURITY.md).

- For a bug, include the affected package and version, operating system,
  PHP version, minimal reproduction, expected result and actual result.
- For a proposal, describe the use case, constraints, alternatives and
  acceptance criteria. Record open questions before committing to a design.

Use a work label and add the affected package scopes. Add `future` when
the idea is worth keeping but implementation is deferred.

| Label | When to use it |
| --- | --- |
| `bug` | Existing behavior differs from the expected result. |
| `enhancement` | A new capability or behavior change is proposed. |
| `documentation` | Guides, examples or API documentation need work. |
| `testing` | The primary goal is better test coverage or reliability. |
| `refactoring` | Internal structure changes while behavior stays the same. |
| `performance` | The goal is to improve a measurable resource or timing metric. |
| `architecture` | A design decision or package boundary needs discussion. |
| `maintenance` | Dependencies, tooling or routine upkeep need attention. |
| `security` | Security work is safe to discuss publicly. |
| `future` | Work is deferred. No release date is implied. |
| `scope:core` | Core runtime and contracts. |
| `scope:toolkit` | Developer tools, generators and commands. |
| `scope:skeleton` | Application setup and configuration. |

For example, a proposed database transfer command belongs under
`enhancement`, `scope:toolkit` and `future` while it is on the backlog.
When work starts, revisit the acceptance criteria and remove `future`.
For repository-wide work, omit package scopes when none applies.

## Development environment

Contributors should have:

- Git.
- Composer 2.
- A PHP version compatible with the package being modified.
- The PHP extensions required by its dependencies.

Follow the [local development guide](docs/development/getting-started.md)
to install both development environments and run `composer check`.
Consult each affected package for additional testing instructions.

## Test-driven development

NomadRelay follows an incremental test-driven development workflow.

1. RED: Write a failing test that describes the expected behavior.
2. GREEN: Implement the smallest change that satisfies the test.
3. REFACTOR: Improve the implementation while keeping tests green.

Bug fixes should include a regression test whenever applicable.

Tests should be deterministic, isolated and independent of execution
order.

## Coding conventions

- Write source code, PHPDoc and technical documentation in English.
- Use strict types in PHP files.
- Prefer explicit types and predictable behavior.
- Prefer final and readonly classes where appropriate.
- Avoid unnecessary PHPDoc annotations.
- Follow the coding standards configured by the relevant package.
- Respect the repository's EditorConfig and Git attributes.
- Avoid deprecated APIs and internal dependency implementation details.

## Dependency management

Every dependency must have a clear purpose.

Before introducing a dependency:

- Verify its public API and supported versions.
- Evaluate its maintenance status and compatibility.
- Consider its impact on installation size and runtime resources.
- Determine whether it belongs in runtime or development dependencies.

Packages must explicitly declare the dependencies they use.

A package must remain functional when installed independently of
the monorepo.

## Branch conventions

Create a dedicated branch for each coherent contribution.

Recommended branch prefixes:

| Prefix        | Purpose                |
|---------------|------------------------|
| `feat/`       | New features           |
| `fix/`        | Bug fixes              |
| `refactor/`   | Internal improvements  |
| `docs/`       | Documentation          |
| `test/`       | Testing improvements   |
| `chore/`      | Maintenance            |
| `ci/`         | Continuous integration |
| `release/`    | Release preparation    |
| `experiment/` | Technical experiments  |

Avoid combining unrelated changes in the same branch.

## Commit conventions

Use Conventional Commits and write commit messages in English.

Examples:

- `feat(core): introduce application lifecycle hooks`
- `fix(toolkit): handle missing configuration directories`
- `docs(skeleton): document installation requirements`
- `test(core): cover invalid module definitions`
- `chore(deps): update development dependencies`
- `ci: validate package compatibility`

Keep commits focused, reviewable and logically consistent.

## Quality checks

Run the relevant quality checks before submitting changes.

For PHP packages, this generally includes:

- Composer configuration validation.
- Automated tests.
- Static analysis.
- Coding standard checks.
- Dependency security audits.

Changes affecting multiple packages should also be verified through
the relevant integration tests.

Do not suppress failing checks without understanding and documenting
the underlying cause.

## Pull requests

Before submitting a pull request:

- Verify that the changes address a clearly defined concern.
- Review the complete diff.
- Include relevant tests.
- Update affected documentation.
- Identify compatibility and dependency changes.
- Verify that no sensitive information is included.

A pull request should explain the motivation, implementation,
validation performed and any known limitations.

Link the issue in the pull request. Use `Refs #N` for partial work and
`Closes #N` when merging into `main` will satisfy the acceptance criteria.

## Review and merge

Reviewers compare the diff with the acceptance criteria and inspect the
CI results. Resolve review comments and investigate failures before merging.
Maintainers decide when to merge under the repository's branch protections.
After merging, confirm that completed issues are closed and track remaining
work separately.

## Package distribution and releases

Use the [release preparation guide](docs/release-preparation.md) to preview
and update a package changelog and its installation examples before distribution.

A merge into `main` does not publish a package. For each affected package,
maintainers follow the [distribution workflow](docs/architecture/distribution.md).

1. Check the package mapping in [nomade-dist.json](nomade-dist.json).
   Stop if the package has no configured destination.
2. Check distribution status with NomadeDist. Review the prepared commit,
   destination repository and target branch, then run the publication dry run.
3. Confirm publication only after reviewing the result. Verify the remote
   commit afterwards. If publication is interrupted, check the remote state
   before retrying.
4. Decide separately whether the package needs a release. Review its changes
   since the last tag, choose the package version and document compatibility
   changes and upgrade steps. Create the tag and release for the verified
   commit. Mark alpha versions as pre-releases.

## Documentation

Write technical documentation in English.

Keep documentation accurate, concise and consistent with the
implemented behavior.

Clearly distinguish available functionality from planned features
and experimental work.

## Security

Never commit credentials, access tokens, private keys, production
data or sensitive configuration.

Follow the [security policy](SECURITY.md) when reporting suspected
vulnerabilities.

## AI-assisted contributions

AI-assisted development is permitted.

Contributors remain responsible for understanding, reviewing and
testing all submitted changes.

Verify external APIs against official documentation or source code.

Pay particular attention to deprecated methods, unsupported assumptions,
security implications and dependency compatibility.

AI-generated output does not replace technical judgment, automated
testing or human review.

## License

NomadRelay is distributed under the MIT License.

By contributing to the project, you agree that your contributions
are distributed under the same license.

See [LICENSE](LICENSE) for details.

## Final principle

Keep NomadRelay lightweight, understandable and reliable.

Introduce complexity only when it solves a demonstrated problem.
