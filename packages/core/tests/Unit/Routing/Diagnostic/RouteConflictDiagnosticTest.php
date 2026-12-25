<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Routing\FailingRoutesProvider;
use NomadRelay\Tests\Support\TestBase;
use RuntimeException;

/**
 * Tests the conversion of route conflict inspections
 * into standardized diagnostic results.
 */
final class RouteConflictDiagnosticTest extends TestBase
{
    /**
     * Verifies that compatible route registrations produce
     * a single successful diagnostic result.
     */
    public function testReportsSuccessWhenNoRouteConflictsExist(): void
    {
        $router = new Router(
            modules: [],
            applicationRoutes: [
                $this->tools->createStaticRoute(
                    name: 'weather.index',
                    path: '/api/weather',
                    body: '[]',
                    methods: ['GET'],
                ),
                $this->tools->createStaticRoute(
                    name: 'weather.create',
                    path: '/api/weather',
                    body: '{}',
                    methods: ['POST'],
                ),
            ],
        );

        $diagnostic = new RouteConflictDiagnostic($router);

        $results = [...$diagnostic->inspect()];

        $this->assertCount(1, $results);

        $this->assertSame(
            DiagnosticSeverity::Success,
            $results[0]->severity,
        );

        $this->assertSame(
            'route.conflicts.none',
            $results[0]->code,
        );

        $this->assertSame(
            'No route conflicts detected.',
            $results[0]->message,
        );
    }

    /**
     * Verifies that an empty router produces a single successful
     * diagnostic result without reporting any conflicts.
     */
    public function testReportsSuccessWhenRouterIsEmpty(): void
    {
        $router = new Router(
            modules: [],
        );

        $diagnostic = new RouteConflictDiagnostic($router);

        $results = [...$diagnostic->inspect()];

        $this->assertCount(1, $results);

        $this->assertSame(
            DiagnosticSeverity::Success,
            $results[0]->severity,
        );

        $this->assertSame(
            'route.conflicts.none',
            $results[0]->code,
        );

        $this->assertSame(
            'No route conflicts detected.',
            $results[0]->message,
        );
    }

    /**
     * Verifies that duplicate route names produce an error
     * diagnostic regardless of their paths or HTTP methods.
     */
    public function testReportsDuplicateRouteName(): void
    {
        $router = new Router(
            modules: [],
            applicationRoutes: [
                $this->tools->createStaticRoute(
                    name: 'weather.index',
                    path: '/api/weather',
                    body: '',
                    methods: ['GET'],
                ),
                $this->tools->createStaticRoute(
                    name: 'weather.index',
                    path: '/api/forecast',
                    body: '',
                    methods: ['POST'],
                ),
            ],
        );

        $diagnostic = new RouteConflictDiagnostic($router);

        $results = [...$diagnostic->inspect()];

        $this->assertCount(1, $results);

        $this->assertSame(
            DiagnosticSeverity::Error,
            $results[0]->severity,
        );

        $this->assertSame(
            RouteConflictType::DuplicateName->value,
            $results[0]->code,
        );

        $this->assertSame(
            'Duplicate route name detected.',
            $results[0]->message,
        );
    }

    /**
     * Verifies that overlapping HTTP methods on equivalent paths
     * produce an error diagnostic.
     */
    public function testReportsOverlappingHttpMethods(): void
    {
        $router = new Router(
            modules: [],
            applicationRoutes: [
                $this->tools->createStaticRoute(
                    name: 'weather.index',
                    path: '/api/weather',
                    body: '',
                    methods: ['GET', 'POST'],
                ),
                $this->tools->createStaticRoute(
                    name: 'weather.update',
                    path: '/api/weather',
                    body: '',
                    methods: ['POST', 'PUT'],
                ),
            ],
        );

        $diagnostic = new RouteConflictDiagnostic($router);

        $results = [...$diagnostic->inspect()];

        $this->assertCount(1, $results);

        $this->assertSame(
            DiagnosticSeverity::Error,
            $results[0]->severity,
        );

        $this->assertSame(
            RouteConflictType::MethodOverlap->value,
            $results[0]->code,
        );

        $this->assertSame(
            'Overlapping route methods detected.',
            $results[0]->message,
        );
    }

    /**
     * Verifies that a single pair of routes violating multiple
     * conflict rules produces one diagnostic per violation.
     */
    public function testReportsMultipleConflictsForSameRoutePair(): void
    {
        $router = new Router(
            modules: [],
            applicationRoutes: [
                $this->tools->createStaticRoute(
                    name: 'weather.index',
                    path: '/api/weather',
                    body: '',
                    methods: ['GET'],
                ),
                $this->tools->createStaticRoute(
                    name: 'weather.index',
                    path: '/api/weather',
                    body: '',
                    methods: ['GET'],
                ),
            ],
        );

        $diagnostic = new RouteConflictDiagnostic($router);

        $results = [...$diagnostic->inspect()];

        $this->assertCount(2, $results);

        $this->assertSame(
            DiagnosticSeverity::Error,
            $results[0]->severity,
        );

        $this->assertSame(
            RouteConflictType::DuplicateName->value,
            $results[0]->code,
        );

        $this->assertSame(
            'Duplicate route name detected.',
            $results[0]->message,
        );

        $this->assertSame(
            DiagnosticSeverity::Error,
            $results[1]->severity,
        );

        $this->assertSame(
            RouteConflictType::MethodOverlap->value,
            $results[1]->code,
        );

        $this->assertSame(
            'Overlapping route methods detected.',
            $results[1]->message,
        );
    }

    /**
     * Verifies that diagnostic results do not expose sensitive
     * route names or internal application paths.
     */
    public function testDoesNotExposeSensitiveRouteInformation(): void
    {
        $name = 'internal.admin.credentials';
        $path = '/internal/admin/credentials';

        $router = new Router(
            modules: [],
            applicationRoutes: [
                $this->tools->createStaticRoute(
                    name: $name,
                    path: $path,
                    body: '',
                    methods: ['GET'],
                ),
                $this->tools->createStaticRoute(
                    name: $name,
                    path: $path,
                    body: '',
                    methods: ['GET'],
                ),
            ],
        );

        $diagnostic = new RouteConflictDiagnostic($router);

        $results = [...$diagnostic->inspect()];

        $this->assertCount(2, $results);

        foreach ($results as $result) {
            $this->assertSame(
                DiagnosticSeverity::Error,
                $result->severity,
            );

            $this->assertStringNotContainsString(
                $name,
                $result->message,
            );

            $this->assertStringNotContainsString(
                $path,
                $result->message,
            );

            $this->assertStringNotContainsString(
                $name,
                $result->code,
            );

            $this->assertStringNotContainsString(
                $path,
                $result->code,
            );
        }
    }

    /**
     * Verifies that route collection failures propagate without
     * producing misleading diagnostic results.
     */
    public function testPropagatesRouteCollectionExceptions(): void
    {
        $exception = new RuntimeException(
            'Controller discovery failed.',
        );

        $router = new Router(
            modules: [],
            controllerRoutes: new FailingRoutesProvider($exception),
        );

        $diagnostic = new RouteConflictDiagnostic($router);

        $results = [];

        try {
            foreach ($diagnostic->inspect() as $result) {
                $results[] = $result;
            }

            $this->fail('Expected route collection to fail.');
        } catch (RuntimeException $caught) {
            $this->assertSame($exception, $caught);
            $this->assertSame([], $results);
        }
    }
}
