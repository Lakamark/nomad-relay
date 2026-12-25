<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Controller;

use NomadRelay\Contracts\Routing\RouteRegistrationsProviderInterface;
use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Routing\Router;
use NomadRelay\Routing\RouteRegistration;
use NomadRelay\Tests\Fixtures\Modules\TestRoutingModule;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\HistoryController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

final class ControllerRouteCollectionTest extends TestBase
{
    /**
     * Verifies that diagnostics preserve origin metadata supplied
     * by an independent route registrations provider.
     */
    public function testSupportsCustomRouteRegistrationsProvider(): void
    {
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'application.weather',
            path: '/api/weather',
            body: '',
        );

        $communityRoute = $this->tools->createStaticRoute(
            name: 'community.weather',
            path: '/api/weather',
            body: '',
        );

        $origin = RouteOrigin::module(TestRoutingModule::class);

        $provider = $this->createStub(
            RouteRegistrationsProviderInterface::class,
        );

        $provider->method('routes')
            ->willReturn([$communityRoute]);

        $provider->method('registrations')
            ->willReturn([
                new RouteRegistration(
                    definition: $communityRoute,
                    origin: $origin,
                ),
            ]);

        $router = new Router(
            modules: [],
            applicationRoutes: [$applicationRoute],
            controllerRoutes: $provider,
        );

        $conflicts = $router->diagnoseRoutes();

        $this->assertCount(1, $conflicts);

        $conflict = $conflicts[0];

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflict->type,
        );

        $this->assertSame($applicationRoute, $conflict->first);
        $this->assertSame($communityRoute, $conflict->second);
        $this->assertSame($origin, $conflict->secondOrigin);
    }

    #[DataProvider('collectionOrderProvider')]
    public function testResolvesControllersOnlyOnce(
        bool $diagnosticsFirst,
    ): void {
        {
            $container = $this->createMock(ContainerInterface::class);

            $container
                ->expects($this->exactly(2))
                ->method('get')
                ->willReturnMap([
                    [
                        ForecastController::class,
                        new ForecastController(),
                    ],
                    [
                        HistoryController::class,
                        new HistoryController(
                            new WeatherService('Montreal'),
                        ),
                    ],
                ]);

            $provider = new ControllerRouteProvider(
                new ControllerDiscovery(),
                new ControllerResolver($container),
            );

            $collection = new ControllerRouteCollection(
                [new WeatherModule()],
                $provider,
            );

        if ($diagnosticsFirst) {
            $registrations = iterator_to_array(
                $collection->registrations(),
                false,
            );

            $first = $collection->routes();
        } else {
            $first = $collection->routes();

            $registrations = iterator_to_array(
                $collection->registrations(),
                false,
            );
        }

            $second = $collection->routes();

            $repeatedRegistrations = iterator_to_array(
                $collection->registrations(),
                false,
            );

            $this->assertCount(2, $first);
            $this->assertSame($first, $second);

            $this->assertCount(2, $registrations);
            $this->assertCount(2, $repeatedRegistrations);

        foreach ($registrations as $index => $registration) {
            $this->assertSame(
                $first[$index],
                $registration->definition,
            );

            $this->assertSame(
                $registration->definition,
                $repeatedRegistrations[$index]->definition,
            );

            $this->assertEquals(
                $registration->origin,
                $repeatedRegistrations[$index]->origin,
            );
        }
        }
    }

    /**
     * Provides the supported route collection access orders.
     *
     * @return iterable<string, array{bool}>
     */
    public static function collectionOrderProvider(): iterable
    {
        yield 'routing before diagnostics' => [false];

        yield 'diagnostics before routing' => [true];
    }
}
