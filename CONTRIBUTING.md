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
