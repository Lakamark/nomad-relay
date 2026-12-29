# Contributing to NomadRelay Skeleton

Thank you for your interest in improving NomadRelay Skeleton.

The Skeleton provides a lightweight starting point for applications
built with NomadRelay Core and Toolkit.

## Development principles

- Keep the application lightweight and understandable.
- Favor explicit configuration and dependency injection.
- Avoid unnecessary abstractions.
- Preserve compatibility with supported PHP versions.
- Keep application-specific behavior outside reusable packages.
- Document public classes, methods and configuration options.
- Never commit credentials or sensitive information.

## Development requirements

- PHP 8.4.1 or later within the PHP 8.x series.
- Composer 2.
- Git.
- PHP extensions required by Composer dependencies.

## Getting started

Install the development dependencies.

```sh
composer install
```

Run the application checks.

```sh
composer check
```

## Testing

Follow a test-driven development workflow whenever practical.

1. Write a failing test that describes the expected behavior.
2. Implement the smallest change that satisfies the test.
3. Refactor while keeping the tests passing.
4. Update the relevant documentation.

Use PHPUnit for automated testing.

Keep unit tests isolated and avoid unnecessary filesystem,
network or process-wide environment changes.

### Testing bootstrap changes

Keep HTTP and console initialization in [bootstrap/app.php](bootstrap/app.php).
Register application services through the provider. Keep reusable validation
in Core and exercise Skeleton-specific wiring through the real entry points.

When working in the NomadRelay monorepo, run these commands from its root.

```sh
composer install:skeleton
composer check:skeleton
```

The second command includes the package checks, HTTP and console smoke
checks, and standalone tests under `tests/Standalone/Skeleton/` in the
monorepo. Keep package tests runnable with the Skeleton alone. Use
`SkeletonWorkspace` and `SkeletonProcessRunner` in the monorepo suite
when a test needs temporary configuration files or a controlled process
environment. Leave the developer's local environment files untouched.

When adding an environment key, document it in [.env.example](.env.example)
with a safe example and declare it in [config/environment.php](config/environment.php).
Check both HTTP and CLI behavior with the setting present and absent.

### Verify the distributed application

Test the archive on PHP 8.4.1 and a current supported PHP 8.x release.
Use separate directories for `composer install` and
`composer install --no-dev --prefer-dist --optimize-autoloader`.
Run `composer check` in the development copy. In both copies, check
`php relay route:list`, `php relay diagnostic:run` and `GET /api/status`.

The monorepo HTTP fixture `HttpServerRunner.php` starts a PHP server
on a temporary loopback port. Use it for response headers, HEAD bodies
and server-side logging. Cover handled environment failures with a
synthetic private value. Check CLI standard error and exit status,
the generic HTTP 500 response and the absence of that value in responses
and logs. Verify normal startup after restoring valid configuration.

Run the [README walkthrough](README.md) in a fresh extraction when
changing generators. Verify relative documentation links against the
archive because distribution rules exclude contributor-only files.

## Coding standards

- Follow PSR-12.
- Enable strict types in PHP files.
- Use explicit parameter and return types.
- Prefer immutable configuration objects.
- Use PHPDoc to document public APIs and complex types.
- Write code, comments and documentation in English.

## Quality checks

Run all application quality checks before submitting changes.

```sh
composer check
```

Individual checks can also be executed independently.

```sh
composer validate --strict
composer check-platform-reqs
composer test
composer analyse
composer lint
composer audit --locked
```

Automatically fix supported coding standard violations when needed.

```sh
composer lint:fix
```

Review generated changes before committing them.

Do not suppress analysis errors or security advisories without
documenting and reviewing the reason.

## Branch naming

Use descriptive branch names with a consistent prefix.

| Prefix | Purpose |
|--------|---------|
| `feat/` | New features |
| `fix/` | Bug fixes |
| `refactor/` | Internal improvements |
| `docs/` | Documentation |
| `test/` | Test improvements |
| `chore/` | Maintenance |
| `release/` | Release preparation |

## Commit messages

Use Conventional Commits where appropriate.

Examples:

```text
feat(configuration): introduce application environment loading
fix(http): preserve request identifiers in error responses
test(modules): verify disabled module isolation
docs(configuration): document environment variables
```

## Pull requests

- Create a dedicated branch for each coherent change.
- Keep changes focused and reviewable.
- Include regression tests for bug fixes.
- Update documentation when behavior changes.
- Ensure all quality checks pass.
- Explain the motivation behind significant architectural changes.

## Security

Follow the [security policy](SECURITY.md) when reporting suspected
vulnerabilities.

## Derived applications

Projects created from this Skeleton should adapt these contribution
guidelines to their own development workflow.

## License

Contributions are distributed under the [MIT License](LICENSE).
