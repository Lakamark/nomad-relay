<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator\Module;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Tests\Support\ModuleIntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests routing behavior of generated HTTP modules.
 *
 * Covers explicit route registration, attribute discovery
 * and controller request handling.
 */
final class ModuleRoutingTest extends ModuleIntegrationTestCase
{
    /**
     * Verifies route definitions for each routing strategy.
     *
     * @param class-string<RoutesProviderInterface> $expectedModuleType
     */
    #[DataProvider('routingProvider')]
    public function testModuleProvidesControllerRoute(
        string $name,
        bool $attributes,
        string $expectedModuleType,
        string $expectedRouteName,
        string $expectedPath,
    ): void {
        $this->generateAndLoadHttpModule(
            name: $name,
            attributes: $attributes,
        );

        $moduleClass = sprintf(
            'NomadRelayGenerated\\Http\\%s\\%sModule',
            $name,
            $name,
        );

        $container = new ContainerFactory()->create();

        $module = $container->get($moduleClass);

        $this->assertInstanceOf($expectedModuleType, $module);

        $routes = [...$module->routes()];

        $this->assertCount(1, $routes);

        $route = $routes[0];

        $this->assertInstanceOf(RouteDefinition::class, $route);
        $this->assertSame($expectedRouteName, $route->name);
        $this->assertSame($expectedPath, $route->path);
        $this->assertSame(['GET'], $route->methods);
    }

    public function testGeneratedHttpRouteReturnsJsonResponse(): void
    {
        $this->generateAndLoadHttpModule('Station');

        $moduleClass = 'NomadRelayGenerated\\Http\\Station\\StationModule';

        $container = new ContainerFactory()->create();

        $module = $container->get($moduleClass);

        $this->assertInstanceOf(RoutesProviderInterface::class, $module);

        $routes = [...$module->routes()];

        $this->assertCount(1, $routes);

        $request = Request::create('/api/station', 'GET');

        $response = ($routes[0]->handler)($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('[]', $response->getContent());
    }

    public function testGeneratedHttpControllerDeclaresRouteAttribute(): void
    {
        $this->generateAndLoadHttpModule(
            name: 'Monitor',
            attributes: true,
        );

        $controllerClass = 'NomadRelayGenerated\\Http\\Monitor\\Controller\\MonitorController';

        $container = new ContainerFactory()->create();

        $controller = $container->get($controllerClass);

        $this->assertIsObject($controller);

        $method = new ReflectionMethod($controller, 'index');

        $attributes = $method->getAttributes(Route::class);

        $this->assertCount(1, $attributes);

        $route = $attributes[0]->newInstance();

        $this->assertInstanceOf(Route::class, $route);
        $this->assertSame('monitor.index', $route->name);
        $this->assertSame('/api/monitor', $route->path);
        $this->assertSame(['GET'], $route->methods);
    }

    public function testGeneratedExplicitHttpControllerDoesNotDeclareRouteAttributes(): void
    {
        $this->generateAndLoadHttpModule(
            name: 'Device',
            attributes: false,
        );

        $controllerClass = 'NomadRelayGenerated\\Http\\Device\\Controller\\DeviceController';

        $container = new ContainerFactory()->create();

        $controller = $container->get($controllerClass);

        $this->assertIsObject($controller);

        $method = new ReflectionMethod($controller, 'index');

        $attributes = $method->getAttributes(Route::class);

        $this->assertCount(0, $attributes);
    }

    /**
     * Provides routing configurations and expected route definitions.
     *
     * @return iterable<string, array{
     *     string,
     *     bool,
     *     class-string<RoutesProviderInterface>,
     *     string,
     *     string
     * }>
     */
    public static function routingProvider(): iterable
    {
        yield 'explicit routing' => [
            'Radar',
            false,
            RoutesProviderInterface::class,
            'radar.index',
            '/api/radar',
        ];

        yield 'attribute-based routing' => [
            'Temperature',
            true,
            AbstractHttpModule::class,
            'temperature.index',
            '/api/temperature',
        ];
    }
}
