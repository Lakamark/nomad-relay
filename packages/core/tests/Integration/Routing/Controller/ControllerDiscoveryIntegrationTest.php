<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing\Controller;

use NomadRelay\Routing\AttributeRouteReader;
use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\HistoryController;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ControllerDiscoveryIntegrationTest extends TestBase
{
    public function testResolvesDiscoveredControllersWithTheirDependencies(): void
    {
        $service = new WeatherService('Québec');

        $controllers = $this->resolveWeatherControllers($service);

        $this->assertCount(2, $controllers);

        $this->assertInstanceOf(
            ForecastController::class,
            $controllers[0],
        );

        $this->assertInstanceOf(
            HistoryController::class,
            $controllers[1],
        );

        $this->assertSame(
            $service,
            $controllers[1]->weatherService(),
        );
    }

    public function testDiscoversRoutesFromResolvedControllers(): void
    {
        $service = new WeatherService('Québec');

        $controllers = $this->resolveWeatherControllers($service);

        $routes = [];

        foreach ($controllers as $controller) {
            foreach (AttributeRouteReader::read($controller) as $route) {
                $routes[] = $route;
            }
        }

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

        $this->assertSame(
            [
                ['GET'],
                ['GET'],
            ],
            array_column($routes, 'methods'),
        );
    }

    public function testExecutesDiscoveredControllerHandlers(): void
    {
        $service = new WeatherService('Québec');

        $controllers = $this->resolveWeatherControllers($service);

        $responses = [];

        foreach ($controllers as $controller) {
            foreach (AttributeRouteReader::read($controller) as $route) {
                $request = Request::create($route->path, 'GET');

                $response = ($route->handler)($request);

                $this->assertInstanceOf(JsonResponse::class, $response);

                $this->assertSame(
                    Response::HTTP_OK,
                    $response->getStatusCode(),
                );

                $this->assertSame(
                    'application/json',
                    $response->headers->get('Content-Type'),
                );

                $content = $response->getContent();

                $this->assertIsString($content);

                $responses[$route->name] = $content;
            }
        }

        $this->assertCount(2, $responses);

        $this->assertJsonStringEqualsJsonString(
            '[]',
            $responses['weather.forecast.index'],
        );

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Québec"}',
            $responses['weather.history.index'],
        );
    }

    /**
     * @return list<object>
     */
    private function resolveWeatherControllers(
        WeatherService $service,
    ): array {
        $container = $this->tools->createContainer([
            WeatherService::class => $service,
        ]);

        $discovery = new ControllerDiscovery();
        $resolver = new ControllerResolver($container);

        $classes = $discovery->discover(WeatherModule::class);

        return $resolver->resolve($classes);
    }
}
