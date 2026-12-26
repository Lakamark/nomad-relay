<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Diagnostic;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests the integration between Core route conflict diagnostics
 * and the Toolkit diagnostic runner.
 */
final class RouteConflictDiagnosticIntegrationTest extends TestCase
{
    /**
     * Verifies that an application without registered routes
     * produces an explicit successful diagnostic result.
     */
    public function testReportsSuccessForEmptyRouter(): void
    {
        $runtime = $this->bootRuntime();

        $diagnostic = new RouteConflictDiagnostic($runtime->router);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(1, $report);
        $this->assertFalse($report->isEmpty());
        $this->assertFalse($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        $result = $report->results[0];

        $this->assertSame(
            DiagnosticSeverity::Success,
            $result->severity,
        );

        $this->assertSame(
            'route.conflicts.none',
            $result->code,
        );

        $this->assertSame(
            'No route conflicts detected.',
            $result->message,
        );
    }

    /**
     * Verifies that an application containing multiple valid routes
     * produces a successful diagnostic report.
     */
    public function testReportsSuccessForValidApplicationRoutes(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $runtime = $this->bootRuntime([
            new RouteDefinition(
                'weather.index',
                '/api/weather',
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                'weather.create',
                '/api/weather',
                ['POST'],
                $handler,
            ),
            new RouteDefinition(
                'weather.show',
                '/api/weather/{id}',
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                'weather.update',
                '/api/weather/{id}',
                ['PUT'],
                $handler,
            ),
            new RouteDefinition(
                'weather.delete',
                '/api/weather/{id}',
                ['DELETE'],
                $handler,
            ),
        ]);

        $diagnostic = new RouteConflictDiagnostic($runtime->router);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(1, $report);
        $this->assertFalse($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        $this->assertTrue(
            $report->hasSeverity(DiagnosticSeverity::Success),
        );

        $result = $report->results[0];

        $this->assertSame(
            'route.conflicts.none',
            $result->code,
        );

        $this->assertSame(
            'No route conflicts detected.',
            $result->message,
        );
    }

    /**
     * Verifies that duplicate route names produce a single error
     * diagnostic even when the registered paths differ.
     */
    public function testReportsDuplicateRouteNames(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $runtime = $this->bootRuntime([
            new RouteDefinition(
                'weather.index',
                '/api/weather',
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                'weather.index',
                '/api/forecast',
                ['GET'],
                $handler,
            ),
        ]);

        $diagnostic = new RouteConflictDiagnostic($runtime->router);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(1, $report);
        $this->assertFalse($report->isEmpty());
        $this->assertTrue($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        $result = $report->results[0];

        $this->assertSame(
            DiagnosticSeverity::Error,
            $result->severity,
        );

        $this->assertSame(
            'route.duplicate_name',
            $result->code,
        );

        $this->assertSame(
            'Duplicate route name detected.',
            $result->message,
        );
    }

    /**
     * Verifies that the runner preserves both conflicts detected
     * on the same route pair in their original reporting order.
     */
    public function testPreservesMultipleConflictsForSameRoutePair(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $runtime = $this->bootRuntime([
            new RouteDefinition(
                'weather.index',
                '/api/weather',
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                'weather.index',
                '/api/weather',
                ['GET'],
                $handler,
            ),
        ]);

        $diagnostic = new RouteConflictDiagnostic($runtime->router);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(2, $report);
        $this->assertFalse($report->isEmpty());
        $this->assertTrue($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        [$first, $second] = $report->results;

        $this->assertNotSame($first, $second);

        $this->assertSame(
            DiagnosticSeverity::Error,
            $first->severity,
        );

        $this->assertSame(
            'route.duplicate_name',
            $first->code,
        );

        $this->assertSame(
            'Duplicate route name detected.',
            $first->message,
        );

        $this->assertSame(
            DiagnosticSeverity::Error,
            $second->severity,
        );

        $this->assertSame(
            'route.method_overlap',
            $second->code,
        );

        $this->assertSame(
            'Overlapping route methods detected.',
            $second->message,
        );
    }

    /**
     * Verifies that the runner preserves every conflicting route
     * pair without deduplicating results sharing the same error code.
     */
    public function testPreservesAllConflictingRoutePairs(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $runtime = $this->bootRuntime([
            new RouteDefinition(
                'weather.index',
                '/api/weather',
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                'weather.forecast',
                '/api/weather',
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                'weather.current',
                '/api/weather',
                ['GET'],
                $handler,
            ),
        ]);

        $diagnostic = new RouteConflictDiagnostic($runtime->router);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(3, $report);
        $this->assertTrue($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        foreach ($report as $result) {
            $this->assertSame(
                DiagnosticSeverity::Error,
                $result->severity,
            );

            $this->assertSame(
                'route.method_overlap',
                $result->code,
            );

            $this->assertSame(
                'Overlapping route methods detected.',
                $result->message,
            );
        }

        [$first, $second, $third] = $report->results;

        $this->assertNotSame($first, $second);
        $this->assertNotSame($first, $third);
        $this->assertNotSame($second, $third);
    }

    /**
     * Verifies that standardized diagnostic results do not expose
     * internal route names, paths or sensitive identifiers.
     */
    public function testDoesNotExposeSensitiveRouteInformation(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $routeName = 'internal.administration.credentials.export';
        $routePath = '/private/administration/credentials/{secretToken}';

        $runtime = $this->bootRuntime([
            new RouteDefinition(
                $routeName,
                $routePath,
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                $routeName,
                $routePath,
                ['GET'],
                $handler,
            ),
        ]);

        $diagnostic = new RouteConflictDiagnostic($runtime->router);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(2, $report);
        $this->assertTrue($report->hasErrors());

        $sensitiveValues = [
            $routeName,
            $routePath,
            'internal',
            'administration',
            'credentials',
            'export',
            'private',
            'secretToken',
        ];

        foreach ($report as $result) {
            $this->assertSame(
                DiagnosticSeverity::Error,
                $result->severity,
            );

            $this->assertDiagnosticResultIsConfidential(
                $result,
                $sensitiveValues,
            );
        }
    }

    /**
     * Verifies that filtering a mixed diagnostic report preserves
     * errors from both Core and custom diagnostics in execution order.
     */
    public function testFiltersErrorsFromMixedDiagnosticReport(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $runtime = $this->bootRuntime([
            new RouteDefinition(
                'weather.index',
                '/api/weather',
                ['GET'],
                $handler,
            ),
            new RouteDefinition(
                'weather.forecast',
                '/api/weather',
                ['GET'],
                $handler,
            ),
        ]);

        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

        $first = FakeDiagnostic::withResults($success, $info);
        $routing = new RouteConflictDiagnostic($runtime->router);
        $second = FakeDiagnostic::withResults($warning, $error);
        $silent = FakeDiagnostic::empty();

        $runner = new DiagnosticRunner();

        $report = $runner->run([
            $first,
            $routing,
            $second,
            $silent,
        ]);

        $this->assertCount(5, $report);
        $this->assertTrue($report->hasErrors());
        $this->assertTrue($report->hasWarnings());

        $routeError = $report->results[2];

        $this->assertSame(
            DiagnosticSeverity::Error,
            $routeError->severity,
        );

        $this->assertSame(
            'route.method_overlap',
            $routeError->code,
        );

        $errors = $report->filterBySeverity(DiagnosticSeverity::Error);

        $this->assertNotSame($report, $errors);
        $this->assertCount(2, $errors);

        $this->assertTrue($errors->hasErrors());
        $this->assertFalse($errors->hasWarnings());

        $this->assertFalse(
            $errors->hasSeverity(DiagnosticSeverity::Success),
        );

        $this->assertFalse(
            $errors->hasSeverity(DiagnosticSeverity::Info),
        );

        $this->assertSame(
            [$routeError, $error],
            $errors->results,
        );

        $this->assertSame(
            [$success, $info, $routeError, $warning, $error],
            $report->results,
        );

        $this->assertSame(1, $first->inspectionCount());
        $this->assertSame(1, $second->inspectionCount());
        $this->assertSame(1, $silent->inspectionCount());
    }

    /**
     * Verifies that overlapping HTTP methods on equivalent paths
     * produce a single standardized error diagnostic.
     *
     * @param list<string> $firstMethods
     * @param list<string> $secondMethods
     */
    #[DataProvider('overlappingRouteMethodsProvider')]
    public function testReportsOverlappingRouteMethods(
        string $firstPath,
        array $firstMethods,
        string $secondPath,
        array $secondMethods,
    ): void {
        $handler = static fn (Request $request): Response => new Response();

        $runtime = $this->bootRuntime([
            new RouteDefinition(
                'weather.first',
                $firstPath,
                $firstMethods,
                $handler,
            ),
            new RouteDefinition(
                'weather.second',
                $secondPath,
                $secondMethods,
                $handler,
            ),
        ]);

        $diagnostic = new RouteConflictDiagnostic($runtime->router);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(1, $report);
        $this->assertFalse($report->isEmpty());
        $this->assertTrue($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        $result = $report->results[0];

        $this->assertSame(
            DiagnosticSeverity::Error,
            $result->severity,
        );

        $this->assertSame(
            'route.method_overlap',
            $result->code,
        );

        $this->assertSame(
            'Overlapping route methods detected.',
            $result->message,
        );
    }

    /**
     * Provides representative route registrations with overlapping
     * HTTP methods and equivalent paths.
     *
     * @return iterable<string, array{
     *     string,
     *     list<string>,
     *     string,
     *     list<string>
     * }>
     */
    public static function overlappingRouteMethodsProvider(): iterable
    {
        yield 'identical GET routes' => [
            '/api/weather',
            ['GET'],
            '/api/weather',
            ['GET'],
        ];

        yield 'identical POST routes' => [
            '/api/weather',
            ['POST'],
            '/api/weather',
            ['POST'],
        ];

        yield 'equivalent dynamic parameters' => [
            '/api/weather/{id}',
            ['GET'],
            '/api/weather/{station}',
            ['GET'],
        ];

        yield 'multiple equivalent dynamic parameters' => [
            '/api/weather/{city}/{id}',
            ['GET'],
            '/api/weather/{location}/{station}',
            ['GET'],
        ];

        yield 'GET implicitly accepts HEAD' => [
            '/api/weather',
            ['GET'],
            '/api/weather',
            ['HEAD'],
        ];

        yield 'HEAD conflicts with GET' => [
            '/api/weather',
            ['HEAD'],
            '/api/weather',
            ['GET'],
        ];

        yield 'overlapping HTTP method lists' => [
            '/api/weather',
            ['GET', 'POST'],
            '/api/weather',
            ['POST', 'PUT'],
        ];

        yield 'unrestricted route overlaps explicit method' => [
            '/api/weather',
            [],
            '/api/weather',
            ['DELETE'],
        ];
    }

    /**
     * Creates and boots an isolated application runtime
     * with the supplied application routes.
     *
     * @param list<RouteDefinition> $routes
     */
    private function bootRuntime(array $routes = []): ApplicationRuntime
    {
        $container = new ContainerFactory()->create();

        $factory = $container->get(ApplicationFactory::class);

        $this->assertInstanceOf(ApplicationFactory::class, $factory);

        $runtime = $factory->createRuntime(
            registry: new ModuleRegistry(),
            applicationRoutes: $routes,
        );

        $runtime->application->boot();

        return $runtime;
    }

    /**
     * Verifies that a diagnostic result exposes only its expected
     * public fields and contains no sensitive route information.
     *
     * @param list<string> $sensitiveValues
     */
    private function assertDiagnosticResultIsConfidential(
        DiagnosticResult $result,
        array $sensitiveValues,
    ): void {
        $this->assertEqualsCanonicalizing(
            ['severity', 'code', 'message'],
            array_keys(get_object_vars($result)),
        );

        foreach ($sensitiveValues as $sensitiveValue) {
            $this->assertStringNotContainsStringIgnoringCase(
                $sensitiveValue,
                $result->message,
            );

            $this->assertStringNotContainsStringIgnoringCase(
                $sensitiveValue,
                $result->code,
            );
        }
    }
}
