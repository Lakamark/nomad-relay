<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing\Controller;

use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Tests\Fixtures\Modules\Weather\ManualWeatherModule;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;

final class ControllerRouteProviderIntegrationTest extends TestBase
{
    public function testProvidesRoutesFromDiscoveredControllers(): void
    {
        $service = new WeatherService('Québec');

        $container = $this->tools->createContainer([
            WeatherService::class => $service,
        ]);

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        $routes = iterator_to_array(
            $provider->routesFor(WeatherModule::class),
            false,
        );

        $this->assertCount(2, $routes);

        $this->assertSame(
            [
                'weather.forecast.index',
                'weather.history.index',
            ],
            array_column($routes, 'name'),
        );

        $this->assertSame(
            [
                '/api/weather/forecast',
                '/api/weather/history',
            ],
            array_column($routes, 'path'),
        );
    }

    public function testIgnoresModuleWithoutDiscoveryAttribute(): void
    {
        $service = new WeatherService('Québec');

        $container = $this->tools->createContainer([
            WeatherService::class => $service,
        ]);

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        $routes = iterator_to_array(
            $provider->routesFor(ManualWeatherModule::class),
            false,
        );

        $this->assertSame([], $routes);
    }
}
