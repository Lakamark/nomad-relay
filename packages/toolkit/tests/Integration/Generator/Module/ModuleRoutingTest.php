<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator\Module;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use NomadRelay\Toolkit\Tests\Support\Trait\HttpTestTrait;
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
final class ModuleRoutingTest extends GeneratorIntegrationTestCase
{
    use HttpTestTrait;

    public function testRegistersDiscoveredControllerRouteOnlyOnce(): void
    {
        $generated = $this->generateAndLoadHttpModule(
            name: 'DiscoveryProbe',
            attributes: true,
        );

        $container = new ContainerFactory()->create();

        $module = $container->get($generated['module']);

        $this->assertInstanceOf(AbstractHttpModule::class, $module);

        $router = $this->createModuleRouter($container, $module);

        $routes = $router->routes();

        $this->assertCount(1, $routes);
        $this->assertSame('discoveryprobe.index', $routes[0]->name);
        $this->assertSame('/api/discoveryprobe', $routes[0]->path);
        $this->assertSame(['GET'], $routes[0]->methods);
    }

    public function testGeneratedHttpRouteReturnsJsonResponse(): void
    {
        $generated = $this->generateAndLoadHttpModule('Station');

        $container = new ContainerFactory()->create();

        $module = $container->get($generated['module']);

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
        $generated = $this->generateAndLoadHttpModule(
            name: 'Monitor',
            attributes: true,
        );

        $container = new ContainerFactory()->create();

        $controller = $container->get($generated['controller']);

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
        $generated = $this->generateAndLoadHttpModule(
            name: 'Device',
            attributes: false,
        );

        $container = new ContainerFactory()->create();

        $controller = $container->get($generated['controller']);

        $this->assertIsObject($controller);

        $method = new ReflectionMethod($controller, 'index');

        $attributes = $method->getAttributes(Route::class);

        $this->assertCount(0, $attributes);
    }

    public function testDiscoversRoutesFromModuleAndController(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $result = $generator->generateFiles(
            name: 'Environment',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
                attributes: true,
            ),
        );

        $modulePath = $result->paths()[0];

        $contents = file_get_contents($modulePath);

        $this->assertNotFalse($contents);

        $additionalRoute = <<<'PHP'

        /**
         * Returns the module health status.
         */
        #[\NomadRelay\Attribute\Routing\Route(
            name: 'environment.health',
            path: '/api/environment/health',
            methods: ['GET'],
        )]
        public function health(
            \Symfony\Component\HttpFoundation\Request $request,
        ): \Symfony\Component\HttpFoundation\JsonResponse {
            return new \Symfony\Component\HttpFoundation\JsonResponse([
                'status' => 'ok',
            ]);
        }
    PHP;

        $contents = rtrim($contents);

        $this->assertStringEndsWith('}', $contents);

        $contents = substr($contents, 0, -1)
            . $additionalRoute
            . "\n}\n";

        $this->assertNotFalse(
            file_put_contents($modulePath, $contents),
        );

        $this->loadFixtures(...$result->paths());

        $container = new ContainerFactory()->create();

        $module = $container->get(
            'NomadRelayGenerated\\Http\\Environment\\EnvironmentModule',
        );

        $this->assertInstanceOf(AbstractHttpModule::class, $module);

        $router = $this->createModuleRouter($container, $module);

        $this->assertCount(2, $router->routes());

        $controllerResponse = $router->handle(
            Request::create('/api/environment', 'GET'),
        );

        $this->assertSame(200, $controllerResponse->getStatusCode());
        $this->assertSame('[]', $controllerResponse->getContent());

        $moduleResponse = $router->handle(
            Request::create('/api/environment/health', 'GET'),
        );

        $this->assertSame(200, $moduleResponse->getStatusCode());
        $this->assertSame('{"status":"ok"}', $moduleResponse->getContent());
    }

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
        $generated = $this->generateAndLoadHttpModule(
            name: $name,
            attributes: $attributes,
        );

        $container = new ContainerFactory()->create();

        $module = $container->get($generated['module']);

        $this->assertInstanceOf($expectedModuleType, $module);
        $this->assertInstanceOf(ModuleInterface::class, $module);

        $router = $this->createModuleRouter($container, $module);

        $routes = $router->routes();

        $this->assertCount(1, $routes);

        $route = $routes[0];

        $this->assertInstanceOf(RouteDefinition::class, $route);
        $this->assertSame($expectedRouteName, $route->name);
        $this->assertSame($expectedPath, $route->path);
        $this->assertSame(['GET'], $route->methods);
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
