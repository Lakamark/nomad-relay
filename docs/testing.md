# Testing NomadRelay Core

## Overview

NomadRelay Core uses PHPUnit for unit and integration testing, PHPStan for static analysis,
and PHP_CodeSniffer for coding standards. Shared test infrastructure reduces repetitive setup
without hiding the behavior under test.

## Directory structure

```text
tests/
├── bootstrap.php
├── Fixtures/
│   ├── Application/
│   │   └── ApplicationFactoryFixture.php
│   ├── Console/
│   │   └── Command/
│   │       ├── AliasedCommand.php
│   │       └── HelloCommand.php
│   ├── Generator/
│   │   └── WeatherModule.php
│   └── Modules/
├── Integration/
│   ├── Console/
│   │   ├── Command/
│   │   │   └── BuiltIn/
│   │   │       ├── MakeModuleCommandIntegrationTest.php
│   │   │       ├── ModuleListCommandIntegrationTest.php
│   │   │       └── RouteListCommandIntegrationTest.php
│   │   └── ConsoleIntegrationTest.php
│   └── Generator/
│       └── ModuleGeneratorIntegrationTest.php
├── Support/
│   ├── ConsoleTools.php
│   ├── FilesystemTools.php
│   ├── TestBase.php
│   ├── TestTools.php
│   ├── TwigTools.php
│   └── Trait/
│       ├── ApplicationAssertionTrait.php
│       ├── ContainerMockTrait.php
│       ├── HttpAssertionTrait.php
│       └── MiddlewareMockTrait.php
└── Unit/
    ├── Console/
    │   ├── Command/
    │   │   └── BuiltIn/
    │   │       ├── MakeModuleCommandTest.php
    │   │       ├── ModuleListCommandTest.php
    │   │       └── RouteListCommandTest.php
    │   ├── CommandLoader/
    │   │   └── ValidatingCommandLoaderTest.php
    │   └── ConsoleFactoryTest.php
    ├── Generator/
    │   ├── FileGeneratorTest.php
    │   └── ModuleGeneratorTest.php
    └── Support/
        └── FilesystemToolsTest.php
```

This tree highlights the shared infrastructure rather than listing every test and fixture.

## Bootstrap and test lifecycle

The PHPUnit configuration uses `tests/bootstrap.php` to load the Composer autoloader.
Test classes are autoloaded through the `NomadRelay\\Tests\\` namespace.

`TestBase` extends PHPUnit's `TestCase` and initializes a fresh `TestTools` instance in
`setUp()`. A subclass overriding `setUp()` must call `parent::setUp()` before using the tools.

`TestBase` also performs filesystem cleanup during `tearDown()`.
Temporary directories created through `FilesystemTools` are removed
automatically.

Subclasses overriding `tearDown()` must call `parent::tearDown()`
to preserve the shared cleanup lifecycle.

```mermaid
flowchart TD
    P[PHPUnit] --> B[tests/bootstrap.php]
    B --> A[Composer autoloader]
    P --> S[TestBase setUp]
    S --> T[New TestTools instance]
    T --> F[Shared PSR-17 factory]
    T --> AF[ApplicationFactoryFixture]
    T --> CT[ConsoleTools]
    AF --> F
```

The factory is shared within the test environment, not globally across test cases.

## Choosing a test base

Use `TestBase` when a test benefits from the shared construction tools. Continue using
`PHPUnit\\Framework\\TestCase` directly when no shared tools are required.

```mermaid
flowchart TD
    A[New test] --> B{Needs shared construction tools?}
    B -->|Yes| C[Extend TestBase]
    B -->|No| D[Extend PHPUnit TestCase]
    C --> E[Select optional traits as needed]
    D --> E
```

Traits are opt-in and require a PHPUnit `TestCase` subclass. They are not automatically
included in `TestBase`.

## TestTools

`TestTools` centralizes common test object construction.

| Method                          | Purpose                                                                         |
|---------------------------------|---------------------------------------------------------------------------------|
| `httpFactory()`                 | Access the shared PSR-17 factory.                                               |
| `createRequest()`               | Create a PSR-7 server request.                                                  |
| `createResponse()`              | Create a PSR-7 response.                                                        |
| `createApplicationFactory()`    | Create an application factory using the supplied container and optional logger. |
| `createApplication()`           | Assemble an application using the supplied configuration.                       |
| `createEnabledModuleRegistry()` | Create a registry with all supplied module definitions enabled.                 |
| `createStaticRoute()`           | Create a route returning a fixed HttpFoundation response.                       |
| `createFailingRoute()`          | Create a route throwing the supplied throwable.                                 |
| `createMiddlewareDefinition()`  | Create a middleware definition, with Community as the default origin.           |
| `console()`                     | Access the console testing tools.                                               |
| `filesystem()`                  | Access the filesystem testing tools.                                            |
| `twig()`                        | Access the Twig testing tools.                                                  |

Use explicit construction when object identity, custom behavior, disabled modules, or
invalid input is part of the scenario. Helpers should not obscure the component under test.

### HTTP messages

```php
$request = $this->tools->createRequest('GET', '/api/status');
$response = $this->tools->createResponse(200);
```

Use `httpFactory()` when a component requires a factory directly or when creating streams.

### Routes

```php
$route = $this->tools->createStaticRoute(
    name: 'test.status',
    path: '/api/status',
    body: 'OK',
);
```

Route helpers use Symfony HttpFoundation responses. They do not replace PSR-7 response
helpers. Keep explicit route handlers when testing dynamic parameters or object identity.

## ApplicationFactoryFixture

The fixture constructs an `ApplicationFactory` with a supplied PSR-11 container and an
optional PSR-3 logger. A single PSR-17 factory supplies the required HTTP message factories.
It can also be used independently of `TestTools`.

```mermaid
flowchart TD
    T[TestTools] --> F[ApplicationFactoryFixture]
    T --> H[PSR-17 factory]
    H --> F
    C[PSR-11 container] --> F
    L[PSR-3 logger] --> F
    F --> A[ApplicationFactory]
```

When testing `ApplicationFactory` itself, prefer calling its `create()` method explicitly.
When testing individual pipeline components, assemble those components directly rather than
introducing a dependency on the application factory.

## ConsoleTools

`TestTools::console()` returns the `ConsoleTools` instance associated with the current test.

| Method                      | Purpose                                                                                     |
|-----------------------------|---------------------------------------------------------------------------------------------|
| `createCommandTester()`     | Create a Symfony CommandTester with interactive input and decorated output disabled.        |
| `createApplicationTester()` | Disable automatic process exit on the supplied application and create an ApplicationTester. |

```php
$tester = $this->tools->console()->createApplicationTester($application);
$status = $tester->run(
    ['command' => 'test:hello'],
    ['interactive' => false, 'decorated' => false],
);
$this->assertSame(0, $status);
```

The application helper modifies the supplied application directly. Execution and assertions remain explicit.
Console factory tests cover assembly and initial validation; decorator tests cover resolution and name reservations.
Console integration tests exercise Symfony execution, aliases, disabled commands, and PSR-11 interoperability.

Use `createStub()` for return-value configuration and `createMock()` when verifying interactions. With PHPUnit 13,
use `expects()` when configuring argument expectations through `with()` to avoid deprecated usage.

### Built-in command tests

Use `createCommandTester()` to exercise individual built-in commands with real
registry definitions and named module fixtures. For commands without arguments,
`run()` returns an execution result exposing `statusCode` and `getOutput()`.

```php
$tester = $this->tools->console()->createCommandTester($command);
$result = $tester->run();
$this->assertSame(0, $result->statusCode);
```

`ModuleListCommandTest` covers empty registries, enabled and disabled modules,
registration order, and preservation of registry state. Its output assertions
check the association of identifier, origin, and status without requiring exact
column widths. `ModuleListCommandIntegrationTest` verifies explicit registration
and execution through `ConsoleFactory` and Symfony ApplicationTester.

`RouteListCommandTest` covers empty collections, application and module routes,
multiple HTTP methods, dynamic paths, unrestricted methods (`ANY`), collection
order, and propagation of routing validation exceptions. An intersection mock
verifies that route collection does not call the module's `load()` method. A
throwing route handler detects accidental HTTP handler execution in that scenario.
`RouteListCommandIntegrationTest` verifies explicit registration and successful
execution through `ConsoleFactory` and Symfony ApplicationTester.

`MakeModuleCommandTest` covers command configuration, successful module
generation, invalid arguments, existing file preservation, template
rendering failures, and exit codes.

`MakeModuleCommandIntegrationTest` verifies explicit command registration
and execution through `ConsoleFactory` using the bundled Twig template
and a PHP reference fixture.

## FilesystemTools

`TestTools::filesystem()` returns the filesystem tools associated with
the current test.

The helper provides temporary directory creation, ownership tracking,
and recursive cleanup.

| Method                       | Purpose                                                     |
|------------------------------|-------------------------------------------------------------|
| `createTemporaryDirectory()` | Create and track a unique temporary directory.              |
| `removeTemporaryDirectory()` | Remove a temporary directory owned by the current instance. |
| `cleanup()`                  | Remove all remaining tracked temporary directories.         |

```php
$directory = $this->tools
    ->filesystem()
    ->createTemporaryDirectory();
```

Tests extending `TestBase` benefit from automatic cleanup during
`tearDown()`. Tests using `FilesystemTools` independently remain
responsible for calling `cleanup()`.

Temporary directories are created only when requested.

The helper rejects removal requests for directories that are not
tracked by the current instance. Recursive cleanup handles regular
files, directories, symbolic links, and detected Windows junctions.

### Filesystem testing boundaries

- Temporary directories are intended for trusted test fixtures.
- Symbolic links and detected junctions are removed without intentionally traversing their targets.
- Windows junction detection is platform-specific and heuristic.
- Cleanup does not provide filesystem isolation or protection against concurrent path replacement.
- Cleanup failures are reported through exceptions.
- Platform-specific tests may be skipped when the required filesystem capabilities or permissions are unavailable.

`FilesystemToolsTest` verifies temporary directory creation, ownership,
recursive removal, cleanup, symbolic links, and Windows junction handling.

## TwigTools

`TestTools::twig()` returns the Twig construction tools associated with
the current test.

`createEnvironment()` accepts a Twig `LoaderInterface` and returns a new
Twig environment configured with:

- Automatic escaping disabled.
- Strict variable validation enabled.

### Unit test templates

Use `ArrayLoader` to provide controlled template contents without
depending on the bundled production template.

```php
use Twig\Loader\ArrayLoader;

$twig = $this->tools->twig()->createEnvironment(
    new ArrayLoader([
        'Module.php.twig' => 'Generated module',
    ]),
);
```

### Integration test templates

Use `FilesystemLoader` when testing the actual bundled template.

```php
use Twig\Loader\FilesystemLoader;

$twig = $this->tools->twig()->createEnvironment(
    new FilesystemLoader($templateDirectory),
);
```

The test remains responsible for selecting the loader and its contents.
The helper does not render templates or create files.

The default configuration is intended for source code generation tests,
not as a general-purpose HTML rendering configuration.

## Generator tests

Generator tests exercise real filesystem operations inside temporary
directories and use controlled Twig environments.

| Test                             | Responsibility                                                                                        |
|----------------------------------|-------------------------------------------------------------------------------------------------------|
| `FileGeneratorTest`              | File creation, content preservation, invalid paths, collisions, and filesystem failures.              |
| `ModuleGeneratorTest`            | Argument validation, template variables, generated paths, and rendering failures.                     |
| `ModuleGeneratorIntegrationTest` | Bundled template rendering, reference fixture comparison, and generated module contract verification. |

The reference fixture is located at:

```text
tests/Fixtures/Generator/WeatherModule.php
```

Integration tests compare the generated source against the reference
fixture and verify that a generated module can be loaded, instantiated,
and used through `ModuleInterface`.

See [Generator architecture](architecture/generator.md) for production
contracts and filesystem limitations.

## Optional traits

| Trait                       | Methods                                                                                    |
|-----------------------------|--------------------------------------------------------------------------------------------|
| `ApplicationAssertionTrait` | `assertValidRequestId()`, `assertResponseHasRequestId()`, `assertResponseHasNoRequestId()` |
| `HttpAssertionTrait`        | `assertHttpResponse()`, `assertJsonResponse()`                                             |
| `ContainerMockTrait`        | `createUnusedContainer()`, `createSingleServiceContainer()`                                |
| `MiddlewareMockTrait`       | `createUnusedMiddleware()`                                                                 |

### Application assertions

Request identifiers must contain exactly 32 lowercase hexadecimal characters.
`assertResponseHasNoRequestId()` checks that the header is absent, not merely empty.

### HTTP assertions

`assertHttpResponse()` compares the status code and body string strictly.
`assertJsonResponse()` additionally requires the exact `application/json` Content-Type.
Neither method parses JSON or checks semantic JSON equivalence.

Use PHPUnit's `assertJsonStringEqualsJsonString()` when semantic JSON comparison is needed.
These shared assertions accept PSR-7 responses, not Symfony HttpFoundation responses.

### Mock expectations

`createUnusedContainer()` expects no calls to `get()`.
`createSingleServiceContainer()` expects exactly one call to `get()` with the supplied
identifier and returns the supplied service instance. Neither helper controls `has()`.
`createUnusedMiddleware()` expects no calls to `process()`.

## Example unit test

```php
<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http;

use NomadRelay\Http\HttpPipeline;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Server\RequestHandlerInterface;

#[CoversClass(HttpPipeline::class)]
final class ExamplePipelineTest extends TestBase
{
    use HttpAssertionTrait;

    public function testDelegatesToTerminalHandler(): void
    {
        $request = $this->tools->createRequest('GET', '/');
        $response = $this->tools->createResponse(200);

        $terminal = $this->createMock(RequestHandlerInterface::class);
        $terminal
            ->expects($this->once())
            ->method('handle')
            ->with($this->identicalTo($request))
            ->willReturn($response);

        $pipeline = new HttpPipeline($terminal, []);

        $result = $pipeline->handle($request);

        $this->assertSame($response, $result);
        $this->assertHttpResponse($result, 200, '');
    }
}
```

## Unit and integration tests

Unit tests isolate a component and verify its observable contract. Integration tests verify
collaboration between real components, such as the kernel, module loader, router, middleware,
and HTTP message bridge. Use named fixtures for reusable behavior and mocks or stubs for
controlled dependencies.

Keep assertions outside middleware callbacks when possible: an error boundary catching
`Throwable` may otherwise intercept an assertion failure.

## Development workflow

```mermaid
flowchart LR
    R[RED: failing test] --> G[GREEN: minimal implementation]
    G --> F[Refactor]
    F --> Q[Run quality checks]
    Q --> R
```

Preserve existing assertions and scenarios during refactoring. Add new behavioral guarantees
through dedicated tests rather than silently changing the meaning of existing assertions.

Run the available Composer scripts from the project root:

```bash
composer test
composer test:unit
composer test:integration
composer analyse
composer lint
composer check
```

For a focused test run:

```bash
vendor/bin/phpunit --filter ApplicationFactoryTest
```

Before committing, run `composer check` and `git diff HEAD --check`.

## Design boundaries

Shared test infrastructure is development-only and is not part of the public Core API.
Avoid adding helpers for one-off setup, converting HTTP message types solely to reuse an
assertion, or replacing explicit integration assembly with a helper that hides the behavior
being tested.

See [Application architecture](architecture/application.md) and
[HTTP infrastructure](architecture/http.md) for production component responsibilities.
