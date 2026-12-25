<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing\Controller;

use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

final class ControllerRouteConflictIntegrationTest extends TestBase
{
    /**
     * @param class-string<Throwable> $expectedException
     */
    #[DataProvider('routeConflictProvider')]
    public function testRejectsConflictingApplicationRoute(
        string $name,
        string $path,
        string $expectedException,
    ): void {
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

        $route = new RouteDefinition(
            name: $name,
            path: $path,
            methods: ['GET'],
            handler: static fn (Request $request): JsonResponse =>
            new JsonResponse([]),
        );

        $router = new Router(
            modules: $modules,
            applicationRoutes: [$route],
            controllerRoutes: $collection,
        );

        $this->expectException($expectedException);

        $router->routes();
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
}
