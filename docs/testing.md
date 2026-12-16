# Test NomadRelay Core

Run the repository suite from a source checkout. The installed library
archive excludes tests, static analysis configuration and lab scripts.

## Establish a baseline

```sh
composer install
composer validate --strict
composer check
```

`composer check` runs PHPUnit, PHPStan at maximum level and PHP_CodeSniffer
in sequence. The PHPUnit configuration treats warnings, risky tests and
deprecations as failures. Inspect skips separately with
`vendor/bin/phpunit --display-skipped`.

## Continuous integration

The [Core CI workflow](https://github.com/Lakamark/nomad-relay-core/actions/workflows/ci.yml)
runs on pull requests targeting `main`, pushes to `main`, `ci/**`,
`refactor/**`, `feat/**` and `release/**`, and manual dispatch.
A push to a `doc/` branch alone does not trigger it. Opening or updating its pull request
against `main` does.

| Runner | PHP | Checks |
| --- | --- | --- |
| Ubuntu | 8.4 and 8.5 | Validate Composer metadata, install locked dependencies, run `composer audit --locked` including development packages, check platform requirements, then run PHPUnit, PHPStan and PHP_CodeSniffer through `composer check` |
| Windows PowerShell 5.1 | 8.5 | Run the [five consumer smoke tests](../scripts/README.md) with development dependencies excluded |

The Linux jobs run independently. Inspect both jobs when a test fails.
The Windows job exercises a separate consumer and resolves its own
dependencies. Run `composer check` locally for full suite coverage on Windows.
The workflow does not execute Markdown snippets.

## Work on one behavior

Write the smallest failing example, run it in isolation and confirm the
failure describes the intended behavior. Make the change, rerun the same
test, then refactor with the full suite green.

| Goal | Command |
| --- | --- |
| Run a single test class | `vendor/bin/phpunit --filter ContainerIntegrationTest` |
| Exercise isolated behavior | `composer test:unit` |
| Check component interactions | `composer test:integration` |
| Run both PHPUnit suites | `composer test` |
| Check types | `composer analyse` |
| Check coding standards | `composer lint` |
| Apply fixable style changes and review the diff | `composer fix` |

## Choose a test boundary

Use PHPUnit's `TestCase` when no shared setup is needed. For example,
[ContainerFactoryTest](../tests/Unit/Container/ContainerFactoryTest.php)
constructs the factory directly to exercise definitions and overrides.

Extend `NomadRelay\Tests\Support\TestBase` for shared construction tools.
Each test receives a fresh `$this->tools`. The base class cleans up its
tracked temporary directories after the test. If you override setup or
teardown, preserve the parent calls.

The following method belongs in a `TestBase` subclass.

```php
public function testStartsWithAnEmptyRegistry(): void
{
    $container = $this->tools->createContainer();
    $registry = $this->tools->resolve(
        $container,
        \NomadRelay\Modules\ModuleRegistry::class,
    );

    $this->assertSame([], $registry->definitions());
}
```

`resolve()` checks the runtime type and preserves the class type for
PHPStan. Use `get()` directly when testing missing entries or service
identity. See [ContainerIntegrationTest](../tests/Integration/Container/ContainerIntegrationTest.php)
for nested injection, HTTP dispatch and logger replacement.

## Reuse existing tools

| Tool | Appropriate use |
| --- | --- |
| [TestTools](../tests/Support/TestTools.php) | Build requests, responses, route definitions, registries, applications and containers |
| [ApplicationFactoryFixture](../tests/Fixtures/Application/ApplicationFactoryFixture.php) | Assemble an application with explicit collaborators |
| `$this->tools->console()` | Create a command tester or an application tester. Creating the latter disables auto-exit on the supplied application. |
| `$this->tools->filesystem()` | Allocate a tracked temporary directory for file generation |
| `$this->tools->twig()` | Create a Twig environment from a loader with strict variables and escaping disabled |

For generator tests, isolate each destination, inspect the generated PHP,
and verify an existing file survives a second generation attempt. Use the
shipped template for integration coverage. For a dangling destination link,
verify that the link survives and the target remains absent. When testing console
output, account for line wrapping and check the generated file separately. Temporary directories belong
to the test that created them.

### Optional traits

| Trait                       | Methods                                                                                    |
|-----------------------------|--------------------------------------------------------------------------------------------|
| `ApplicationAssertionTrait` | `assertValidRequestId()`, `assertResponseHasRequestId()`, `assertResponseHasNoRequestId()` |
| `HttpAssertionTrait`        | `assertHttpResponse()`, `assertJsonResponse()`                                             |
| `ContainerMockTrait`        | `createUnusedContainer()`, `createSingleServiceContainer()`                                |
| `MiddlewareMockTrait`       | `createUnusedMiddleware()`                                                                 |

Import only the traits a test uses. HTTP assertions compare the body
strictly. Use PHPUnit's JSON comparison for semantic equality. A missing
request ID header and an empty header are distinct cases.

## Static analysis

`phpstan.neon.dist` analyzes `src` and `tests` using PHP 8.4.1 semantics.
The development [DateTimeZone stub](../stubs/phpstan/DateTimeZone.stub)
preserves the possible `false` return from `getTransitions()`. PHPStan
2.4.0 reported `identical.alwaysFalse` without it. When upgrading PHPStan,
check the parser without the stub registration, clear the result cache and
rerun analysis. Keep the runtime guard for fixed offsets.

## Test the package as a consumer

Run the [PowerShell lab](../scripts/README.md) after committing Core changes.
It runs five scenarios with production dependencies. The HTTP 500 in the
logger scenario is intentional. The lab checks the full Git archive layout,
installs the ZIP through Composer, audits runtime dependencies and compares
installed files with the archive. To inspect the archive manually, run

```powershell
$archive = Join-Path $env:TEMP ("nomadrelay-" + [guid]::NewGuid() + ".zip")
git archive --format=zip --output=$archive HEAD
if ($LASTEXITCODE -ne 0) { throw 'Git archive failed.' }
$destination = Join-Path $env:TEMP ("nomadrelay-" + [guid]::NewGuid())
Expand-Archive -LiteralPath $archive -DestinationPath $destination
Get-ChildItem -LiteralPath $destination -Force
```

Expect `src`, `templates`, `composer.json`, `LICENSE`, `README.md`,
`CHANGELOG.md` and `SECURITY.md`.
Inspect the extracted files before removing the temporary archive and directory.

[Contributing](../CONTRIBUTING.md) · [Documentation](README.md)
