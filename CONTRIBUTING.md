# Contributing to NomadRelay Core

Thank you for your interest in contributing to NomadRelay Core.

NomadRelay Core aims to provide lightweight, modular, and reusable PHP infrastructure without imposing unnecessary
architectural complexity.

Contributions that improve reliability, maintainability, interoperability, documentation, and developer experience are
welcome.

## Getting started

Before contributing, familiarize yourself with the project architecture and development conventions.

- [Documentation overview](docs/README.md)
- [Architecture overview](docs/architecture/README.md)
- [Testing infrastructure](docs/testing.md)

For a change to application assembly, start with the
[consumer tutorial](docs/getting-started.md) and the
[container contract](docs/architecture/container.md). The
[consumer lab](scripts/README.md) exercises committed Core files from a
separate Composer project.

## Development environment

The development environment requires:

- PHP compatible with the requirements defined in `composer.json`.
- Composer.
- Git.
- The PHP extensions required by the project dependencies.

Install the development dependencies:

```bash
composer install
```

Verify the environment:

```bash
composer check
```

## Development workflow

NomadRelay Core follows an incremental, test-driven development approach.

```mermaid
flowchart LR
    A[Identify a requirement] --> B[Write a failing test]
    B --> C[Implement the behavior]
    C --> D[Run the tests]
    D --> E[Refactor]
    E --> F[Run quality checks]
    F --> G[Commit changes]
```

### Test-driven development

Follow the RED, GREEN, REFACTOR cycle whenever introducing new behavior or fixing a defect.

1. Write a test describing the expected behavior.
2. Confirm that the test fails for the expected reason.
3. Implement the minimum necessary behavior.
4. Confirm that the test passes.
5. Refactor without changing the expected behavior.
6. Run the complete quality checks.

Do not remove or weaken existing assertions simply to make a test pass.

## Architectural principles

Contributions should respect the following principles:

- Keep the Core independent of the official NomadRelay Skeleton.
- Prefer explicit dependency injection.
- Maintain clear component responsibilities.
- Prefer established PHP standards over unnecessary custom contracts.
- Introduce abstractions only when they solve an identifiable problem.
- Avoid unnecessary dependencies.
- Preserve encapsulation and predictable behavior.
- Keep public APIs intentional and documented.

Discuss significant architectural changes before implementing them.

## Coding conventions

- Use strict types in PHP source files.
- Follow the project's PSR-4 namespace organization.
- Follow the configured PHP_CodeSniffer rules.
- Maintain compatibility with the configured PHPStan analysis level.
- Write source code, PHPDoc, and technical documentation in English.
- Use descriptive class, method, and variable names.
- Document public contracts, responsibilities, exceptions, and relevant limitations.
- Avoid unnecessary inheritance and mutable shared state.

## Testing conventions

New functionality and bug fixes should include appropriate tests.

Use unit tests to verify individual components and integration tests to verify interactions between components.

Prefer named fixtures, PHPUnit mocks, and stubs over anonymous test implementations.

Use the shared testing infrastructure when it improves readability and reduces duplication.

Do not introduce additional test abstractions without a clear benefit.

See the [testing infrastructure documentation](docs/testing.md) for available tools, fixtures, assertions, and examples.

## Quality checks

The following Composer commands are available:

| Command                     | Purpose                                                 |
|-----------------------------|---------------------------------------------------------|
| `composer test`             | Run the complete test suite.                            |
| `composer test:unit`        | Run unit tests.                                         |
| `composer test:integration` | Run integration tests.                                  |
| `composer analyse`          | Run PHPStan static analysis.                            |
| `composer lint`             | Check coding standards.                                 |
| `composer fix`              | Automatically fix supported coding standard violations. |
| `composer check`            | Run all quality checks.                                 |

Before submitting changes, run:

```bash
composer validate --strict
composer check
git diff --check
```

Review automatically generated changes before committing them.

## Branch conventions

Create a dedicated branch for each contribution.

Recommended branch prefixes:

| Prefix      | Purpose                                                     |
|-------------|-------------------------------------------------------------|
| `feat/`     | New functionality.                                          |
| `fix/`      | Bug fixes.                                                  |
| `refactor/` | Internal improvements without intentional behavior changes. |
| `docs/`     | Documentation changes.                                      |
| `test/`     | Test coverage and testing infrastructure.                   |
| `chore/`    | Maintenance tasks.                                          |

Avoid combining unrelated changes in the same branch.

## Commit conventions

Use descriptive commit messages following the Conventional Commits format.

```text
type(scope): description
```

Examples:

```text
feat(application): introduce application factory
fix(routing): preserve existing request attributes
refactor(tests): centralize shared test infrastructure
test(http): cover repeated middleware delegation
docs(architecture): document application assembly
chore(deps): declare direct PSR dependencies
```

Keep commits focused and logically consistent. Where practical, each commit should leave the project in a functional
state.

## Dependency management

Dependencies must have a clear purpose.

- Prefer explicit declarations for directly used external contracts.
- Avoid unrelated dependency upgrades.
- Review changes to `composer.json` and `composer.lock`.
- Document the reason for introducing a new dependency.
- Preserve compatibility with the supported PHP environment.

Do not introduce a dependency when existing infrastructure already provides an appropriate solution.

## Documentation

Write developer documentation in English. Keep the root README runnable
from a fresh checkout. Put application examples in the
[walkthrough](docs/getting-started.md), component contracts in
[architecture](docs/architecture/README.md) and contributor workflows in
[testing](docs/testing.md). Update the [index](docs/README.md) when adding
a page.

Check example imports, named arguments and expected outputs against the
implementation. Keep planned Skeleton choices separate from current Core
behavior. Keep abandoned prototypes out of developer guides.

See [continuous integration](docs/testing.md#continuous-integration) for the automated checks on pull requests.

## Pull requests

Before submitting a pull request:

- Keep the contribution focused.
- Ensure all quality checks pass.
- Include appropriate tests.
- Update relevant documentation.
- Review the complete Git diff.
- Explain architectural decisions and known limitations.
- Identify breaking changes and dependency changes.

A pull request should explain:

1. What problem the contribution addresses.
2. How the problem is solved.
3. How the changes were tested.
4. Whether public contracts or existing behavior are affected.
5. Any known limitations or follow-up work.

Passing automated checks does not replace code review.

## Security and reliability

NomadRelay Core is designed to support extensibility, but extension mechanisms do not provide a security sandbox.

Do not introduce undocumented trust assumptions, expose sensitive information, or bypass existing validation mechanisms.

Never commit credentials, private keys, access tokens, or sensitive configuration.

Security-sensitive changes require particular attention during implementation and review.

## AI-assisted contributions

AI-assisted development is permitted, provided that contributors remain responsible for the submitted changes.

Generated code must be reviewed, understood, and tested before submission.

Verify external APIs against their official documentation or source code. Pay particular attention to deprecated
methods, unsupported assumptions, security risks, and dependency compatibility.

AI-generated output does not replace technical judgment, automated testing, or human review.

## License

NomadRelay Core is distributed under the MIT license.

By contributing to the project, you agree that your contributions are distributed under the same license.

See [LICENSE](LICENSE) for details.

## Final principle

Keep the Core lightweight, understandable, extensible, and reliable.

Introduce complexity only when it solves a demonstrated problem.

---

[Project overview](README.md) · [Documentation](docs/README.md) · [Architecture](docs/architecture/README.md) · [Testing](docs/testing.md)
