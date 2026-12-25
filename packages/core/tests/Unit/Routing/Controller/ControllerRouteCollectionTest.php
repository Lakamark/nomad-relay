<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Controller;

use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\HistoryController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use Psr\Container\ContainerInterface;

final class ControllerRouteCollectionTest extends TestBase
{
    public function testResolvesControllersOnlyOnce(): void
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

        $first = $collection->routes();
        $second = $collection->routes();

        $this->assertCount(2, $first);
        $this->assertSame($first, $second);
    }
}
