<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing\Controller;

use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\RouteOriginType;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\Climate\ClimateModule;
use NomadRelay\Tests\Fixtures\Modules\Climate\Controller\ClimateController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

final class ControllerRouteConflictIntegrationTest extends TestBase
{
    /**
     * Verifies that diagnostics detect conflicts between controllers
     * automatically discovered from independent modules.
     */
    public function testDiagnosesConflictsBetweenDiscoveredControllers(): void
    {
        $container = $this->tools->createContainer([
            WeatherService::class => new WeatherService('Montreal'),
        ]);

        $modules = [
            new WeatherModule(),
            new ClimateModule(),
        ];

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        $router = new Router(
            modules: $modules,
            controllerRoutes: new ControllerRouteCollection(
                $modules,
                $provider,
            ),
        );

        $conflicts = $router->diagnoseRoutes();

        $this->assertCount(1, $conflicts);

        $conflict = $conflicts[0];

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflict->type,
        );

        $this->assertSame(
            'weather.forecast.index',
            $conflict->first->name,
        );

        $this->assertSame(
            'climate.forecast.index',
            $conflict->second->name,
        );

        $this->assertSame(
            '/api/weather/forecast',
            $conflict->first->path,
        );

        $this->assertSame(
            $conflict->first->path,
            $conflict->second->path,
        );

        $this->assertNotNull($conflict->firstOrigin);
        $this->assertNotNull($conflict->secondOrigin);

        $this->assertSame(
            RouteOriginType::Controller,
            $conflict->firstOrigin->type,
        );

        $this->assertSame(
            WeatherModule::class,
            $conflict->firstOrigin->moduleClass,
        );

        $this->assertSame(
            ForecastController::class,
            $conflict->firstOrigin->controllerClass,
        );

        $this->assertSame(
            'index',
            $conflict->firstOrigin->method,
        );

        $this->assertSame(
            RouteOriginType::Controller,
            $conflict->secondOrigin->type,
        );

        $this->assertSame(
            ClimateModule::class,
            $conflict->secondOrigin->moduleClass,
        );

        $this->assertSame(
            ClimateController::class,
            $conflict->secondOrigin->controllerClass,
        );

        $this->assertSame(
            'forecast',
            $conflict->secondOrigin->method,
        );

        $this->expectException(ConflictingRouteException::class);

        $router->routes();
    }

    /**
     * @param class-string<Throwable> $expectedException
     */
    #[DataProvider('routeConflictProvider')]
    public function testRejectsConflictingApplicationRoute(
        string $name,
        string $path,
        string $expectedException,
    ): void {
        $router = $this->createWeatherRouter($name, $path);

        $this->expectException($expectedException);

        $router->routes();
    }

    /**
     * Verifies that diagnostics identify conflicts between
     * application routes and discovered controller routes.
     */
    #[DataProvider('diagnosticConflictProvider')]
    public function testDiagnosesDiscoveredControllerConflicts(
        string $name,
        string $path,
        RouteConflictType $expectedType,
    ): void {
        $router = $this->createWeatherRouter($name, $path);

        $conflicts = $router->diagnoseRoutes();

        $this->assertCount(1, $conflicts);

        $conflict = $conflicts[0];

        $this->assertSame($expectedType, $conflict->type);

        $this->assertSame($name, $conflict->first->name);
        $this->assertSame($path, $conflict->first->path);

        $this->assertSame(
            'weather.forecast.index',
            $conflict->second->name,
        );

        $this->assertSame(
            '/api/weather/forecast',
            $conflict->second->path,
        );
    }

    /**
     * @return iterable<string, array{string, string, class-string<Throwable>}>
     */
    public static function routeConflictProvider(): iterable
    {
        yield 'duplicate discovered route name' => [
            'weather.forecast.index',
            '/api/alternative',
            DuplicateRouteNameException::class,
        ];

        yield 'conflicting discovered route path and method' => [
            'application.forecast',
            '/api/weather/forecast',
            ConflictingRouteException::class,
        ];
    }

    /**
     * Provides conflicts involving discovered controller routes.
     *
     * @return iterable<string, array{string, string, RouteConflictType}>
     */
    public static function diagnosticConflictProvider(): iterable
    {
        yield 'duplicate discovered controller route name' => [
            'weather.forecast.index',
            '/api/alternative',
            RouteConflictType::DuplicateName,
        ];

        yield 'overlapping discovered controller route methods' => [
            'application.forecast',
            '/api/weather/forecast',
            RouteConflictType::MethodOverlap,
        ];
    }

    /**
     * Creates a router combining an application route
     * with automatically discovered Weather controllers.
     */
    private function createWeatherRouter(
        string $name,
        string $path,
    ): Router {
        $container = $this->tools->createContainer([
            WeatherService::class => new WeatherService('Montreal'),
        ]);

        $modules = [new WeatherModule()];

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        $collection = new ControllerRouteCollection(
            $modules,
            $provider,
        );

        $route = $this->tools->createStaticRoute(
            name: $name,
            path: $path,
            body: '',
        );

        return new Router(
            modules: $modules,
            applicationRoutes: [$route],
            controllerRoutes: $collection,
        );
    }
}
