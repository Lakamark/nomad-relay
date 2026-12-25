<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Application;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Tests\Fixtures\Modules\Http\StatefulHttpModule;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\ApplicationTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Exercises routing and diagnostics on applications assembled by Core.
 */
#[CoversNothing]
final class ApplicationRuntimeIntegrationTest extends ApplicationTestCase
{
    /**
     * Verifies that explicit boot loads the module once before HTTP dispatch.
     */
    public function testBootsModuleOnceAndServesItsRoute(): void
    {
        $module = new StatefulHttpModule();
        $container = $this->tools->createContainer([
            StatefulHttpModule::class => $module,
        ]);

        $this->bootApplication(
            registry: $this->tools->createEnabledModuleRegistry(
                new ModuleDefinition(
                    id: 'lakamark.lifecycle',
                    moduleClass: StatefulHttpModule::class,
                    origin: ModuleOrigin::Community,
                ),
            ),
            container: $container,
        );

        $this->assertSame(1, $module->loadCount());
        $this->assertSame($this->runtime->application, $this->application);

        $response = $this->application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($response, 200, '1');
        $this->assertSame(1, $module->loadCount());
    }

    /**
     * Checks that each runtime serves only its own application routes.
     */
    public function testKeepsRoutesIsolatedWhenReusingTheContainer(): void
    {
        $container = $this->tools->createContainer();
        $route = $this->tools->createStaticRoute('app.status', '/status', 'Ready');
        $first = $this->bootApplication(applicationRoutes: [$route], container: $container);
        $second = $this->bootApplication(container: $container);

        $this->assertNotSame($first->router, $second->router);
        $this->assertSame([$route], $first->router->routes());
        $this->assertSame([], $second->router->routes());

        $response = $first->application->handle($this->tools->createRequest('GET', '/status'));
        $this->assertHttpResponse($response, 200, 'Ready');

        $response = $second->application->handle($this->tools->createRequest('GET', '/status'));
        $this->assertJsonResponse($response, 404, '{"error":"Not found"}');
    }

    /**
     * Checks controller conflicts before dispatch and the generic HTTP error afterward.
     */
    public function testDiagnosesDiscoveredControllerConflictBeforeDispatch(): void
    {
        $container = $this->tools->createContainer([
            WeatherService::class => new WeatherService('Montreal'),
        ]);

        $route = $this->tools->createStaticRoute(
            name: 'application.forecast',
            path: '/api/weather/forecast',
            body: 'Private forecast',
        );

        $this->bootApplication(
            registry: $this->tools->createEnabledModuleRegistry(
                new ModuleDefinition(
                    id: 'lakamark.weather',
                    moduleClass: WeatherModule::class,
                    origin: ModuleOrigin::Community,
                ),
            ),
            applicationRoutes: [$route],
            container: $container,
        );

        $diagnostic = new RouteConflictDiagnostic($this->runtime->router);
        $results = [...$diagnostic->inspect()];

        $this->assertCount(1, $results);
        $this->assertSame(DiagnosticSeverity::Error, $results[0]->severity);
        $this->assertSame(RouteConflictType::MethodOverlap->value, $results[0]->code);

        $response = $this->application->handle(
            $this->tools->createRequest('GET', '/api/weather/forecast'),
        );

        $this->assertJsonResponse($response, 500, '{"error":"Internal server error"}');
    }
}
