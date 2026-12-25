<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Support\TestBase;

/**
 * Tests route conflict diagnostics through the Core
 * dependency injection container.
 */
final class RouteConflictDiagnosticIntegrationTest extends TestBase
{
    /**
     * Verifies that the container automatically resolves the
     * diagnostic using the application-configured router.
     */
    public function testResolvesDiagnosticWithConfiguredRouter(): void
    {
        $router = new Router(
            modules: [],
            applicationRoutes: [
                $this->tools->createStaticRoute(
                    name: 'weather.index',
                    path: '/api/weather',
                    body: '',
                ),
                $this->tools->createStaticRoute(
                    name: 'forecast.index',
                    path: '/api/weather',
                    body: '',
                ),
            ],
        );

        $container = $this->tools->createContainer([
            Router::class => $router,
        ]);

        $diagnostic = $this->tools->resolve(
            $container,
            RouteConflictDiagnostic::class,
        );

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
}
