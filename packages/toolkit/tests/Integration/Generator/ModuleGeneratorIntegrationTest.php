<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Generator\ModuleGenerationOptions;
use NomadRelay\Toolkit\Generator\ModuleGenerator;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Random\RandomException;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Twig\Error\Error;
use Twig\Loader\FilesystemLoader;

/**
 * Tests module generation using the bundled PHP template.
 */
final class ModuleGeneratorIntegrationTest extends TestBase
{
    /**
     * @throws RandomException
     * @throws Error
     */
    public function testGeneratesModuleUsingBundledTemplate(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $path = $generator->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
        );

        $fixturePath = Path::join(
            dirname(__DIR__, 2),
            'Fixtures',
            'Generator',
            'WeatherModule.php',
        );

        $this->assertFileExists($fixturePath);

        $expectedContents = file_get_contents($fixturePath);

        $this->assertNotFalse($expectedContents);
        $this->assertFileExists($path);

        $this->assertSame(
            $expectedContents,
            file_get_contents($path),
        );
    }

    /**
     * @throws RandomException
     * @throws Error
     * @throws ReflectionException
     */
    public function testGeneratedModuleImplementsModuleInterface(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $path = $generator->generate(
            name: 'Clock',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Modules',
        );

        require_once $path;

        $className = 'NomadRelayGenerated\\Modules\\Clock\\ClockModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $module = new $className();

        $this->assertInstanceOf(
            ModuleInterface::class,
            $module,
        );

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $module->load();
    }

    /**
     * @throws RandomException
     * @throws Error
     * @throws ReflectionException
     */
    public function testGeneratesHttpModule(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $path = $generator->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        $this->assertFileExists($path);

        $controllerPath = Path::join(
            $directory,
            'Weather',
            'Controller',
            'WeatherController.php',
        );

        $this->assertFileExists($controllerPath);

        require_once $controllerPath;
        require_once $path;

        $className = 'NomadRelayGenerated\\Http\\Weather\\WeatherModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $container = new ContainerFactory()->create();

        $module = $container->get($className);

        $this->assertInstanceOf(
            ModuleInterface::class,
            $module,
        );

        $this->assertInstanceOf(
            RoutesProviderInterface::class,
            $module,
        );

        $this->assertNotInstanceOf(
            AbstractHttpModule::class,
            $module,
        );

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $module->load();

        $routes = [...$module->routes()];

        $this->assertCount(1, $routes);
        $this->assertInstanceOf(RouteDefinition::class, $routes[0]);
    }

    public function testGeneratesAttributeBasedHttpModule(): void
    {
        $this->generateAndLoadHttpModule(
            name: 'Forecast',
            attributes: true,
        );

        $className = 'NomadRelayGenerated\\Http\\Forecast\\ForecastModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $container = new ContainerFactory()->create();

        $module = $container->get($className);

        $this->assertInstanceOf(AbstractHttpModule::class, $module);

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $module->load();

        $routes = [...$module->routes()];

        $this->assertCount(1, $routes);
        $this->assertInstanceOf(RouteDefinition::class, $routes[0]);
        $this->assertSame('forecast.index', $routes[0]->name);
        $this->assertSame('/api/forecast', $routes[0]->path);
        $this->assertSame(['GET'], $routes[0]->methods);
    }

    public function testGeneratesAttributeBasedHttpModuleWithController(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $result = $generator->generateFiles(
            name: 'Dashboard',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
                attributes: true,
            ),
        );

        $modulePath = Path::join(
            $directory,
            'Dashboard',
            'DashboardModule.php',
        );

        $controllerPath = Path::join(
            $directory,
            'Dashboard',
            'Controller',
            'DashboardController.php',
        );

        $this->assertCount(2, $result);

        $this->assertSame(
            [$modulePath, $controllerPath],
            $result->paths(),
        );

        $this->assertFileExists($modulePath);
        $this->assertFileExists($controllerPath);
    }

    public function testGeneratesHttpModuleWithController(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $result = $generator->generateFiles(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        $modulePath = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $controllerPath = Path::join(
            $directory,
            'Weather',
            'Controller',
            'WeatherController.php',
        );

        $this->assertCount(2, $result);

        $this->assertSame(
            [$modulePath, $controllerPath],
            $result->paths(),
        );

        $this->assertFileExists($modulePath);
        $this->assertFileExists($controllerPath);
    }

    public function testGeneratedHttpControllerIsInstantiable(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $generator->generateFiles(
            name: 'Climate',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        $controllerPath = Path::join(
            $directory,
            'Climate',
            'Controller',
            'ClimateController.php',
        );

        $this->assertFileExists($controllerPath);

        require_once $controllerPath;

        $className = 'NomadRelayGenerated\\Http\\Climate\\Controller\\ClimateController';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated controller class "%s" does not exist.',
                $className,
            ));
        }

        $controller = new $className();

        $this->assertIsObject($controller);

        $reflection = new ReflectionClass($controller);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());
        $this->assertSame($className, $reflection->getName());
    }

    public function testGeneratedHttpModuleReceivesControllerFromContainer(): void
    {
        $this->generateAndLoadHttpModule('ForecastApi');

        $moduleClass = 'NomadRelayGenerated\\Http\\ForecastApi\\ForecastApiModule';

        $controllerClass = 'NomadRelayGenerated\\Http\\ForecastApi\\Controller\\ForecastApiController';

        $container = new ContainerFactory()->create();

        $module = $container->get($moduleClass);
        $controller = $container->get($controllerClass);

        $this->assertInstanceOf(ModuleInterface::class, $module);
        $this->assertIsObject($controller);
        $this->assertSame($controllerClass, $controller::class);

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->hasProperty('controller'));

        $property = $reflection->getProperty('controller');

        $this->assertSame(
            $controller,
            $property->getValue($module),
        );
    }

    public function testGeneratedHttpModuleProvidesControllerRoute(): void
    {
        $this->generateAndLoadHttpModule('Radar');

        $moduleClass = 'NomadRelayGenerated\\Http\\Radar\\RadarModule';

        $container = new ContainerFactory()->create();

        $module = $container->get($moduleClass);

        $this->assertInstanceOf(RoutesProviderInterface::class, $module);

        $routes = [...$module->routes()];

        $this->assertCount(1, $routes);

        $route = $routes[0];

        $this->assertInstanceOf(RouteDefinition::class, $route);
        $this->assertSame('radar.index', $route->name);
        $this->assertSame('/api/radar', $route->path);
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

    public function testGeneratedHttpModuleHandlesRequestThroughApplication(): void
    {
        $this->generateAndLoadHttpModule('Sensor');

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                new ModuleDefinition(
                    id: 'app.sensor',
                    moduleClass: 'NomadRelayGenerated\\Http\\Sensor\\SensorModule',
                    origin: ModuleOrigin::Community,
                ),
            ],
            enabledModuleIds: ['app.sensor'],
        );

        $container = new ContainerFactory()->create();

        $applicationFactory = $container->get(ApplicationFactory::class);

        $this->assertInstanceOf(
            ApplicationFactory::class,
            $applicationFactory,
        );

        $application = $applicationFactory->create(
            registry: $registry,
        );

        $requestFactory = $container->get(
            ServerRequestFactoryInterface::class,
        );

        $this->assertInstanceOf(
            ServerRequestFactoryInterface::class,
            $requestFactory,
        );

        $request = $requestFactory->createServerRequest(
            'GET',
            '/api/sensor',
        );

        $response = $application->handle($request);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertSame(
            '[]',
            (string) $response->getBody(),
        );
    }


    /**
     * Creates a module generator using the bundled Twig templates.
     *
     * Each invocation creates an independent Twig environment
     * and file generator.
     */
    private function createModuleGenerator(): ModuleGenerator
    {
        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        return new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );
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

    public function testGeneratedAttributeBasedHttpModuleReceivesControllerFromContainer(): void
    {
        $this->generateAndLoadHttpModule(
            name: 'Thermostat',
            attributes: true,
        );

        $moduleClass = 'NomadRelayGenerated\\Http\\Thermostat\\ThermostatModule';

        $controllerClass = 'NomadRelayGenerated\\Http\\Thermostat\\Controller\\ThermostatController';

        $container = new ContainerFactory()->create();

        $module = $container->get($moduleClass);
        $controller = $container->get($controllerClass);

        $this->assertInstanceOf(AbstractHttpModule::class, $module);
        $this->assertIsObject($controller);
        $this->assertSame($controllerClass, $controller::class);

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->hasProperty('controller'));

        $property = $reflection->getProperty('controller');

        $this->assertSame(
            $controller,
            $property->getValue($module),
        );
    }

    public function testGeneratedAttributeBasedHttpModuleDiscoversControllerRoutes(): void
    {
        $this->generateAndLoadHttpModule(
            name: 'Temperature',
            attributes: true,
        );

        $moduleClass = 'NomadRelayGenerated\\Http\\Temperature\\TemperatureModule';

        $container = new ContainerFactory()->create();

        $module = $container->get($moduleClass);

        $this->assertInstanceOf(AbstractHttpModule::class, $module);

        $routes = [...$module->routes()];

        $this->assertCount(1, $routes);

        $route = $routes[0];

        $this->assertInstanceOf(RouteDefinition::class, $route);
        $this->assertSame('temperature.index', $route->name);
        $this->assertSame('/api/temperature', $route->path);
        $this->assertSame(['GET'], $route->methods);
    }

    public function testGeneratedAttributeBasedHttpModuleHandlesRequestThroughApplication(): void
    {
        $this->generateAndLoadHttpModule(
            name: 'Humidity',
            attributes: true,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                new ModuleDefinition(
                    id: 'app.humidity',
                    moduleClass: 'NomadRelayGenerated\\Http\\Humidity\\HumidityModule',
                    origin: ModuleOrigin::Community,
                ),
            ],
            enabledModuleIds: ['app.humidity'],
        );

        $container = new ContainerFactory()->create();

        $applicationFactory = $container->get(ApplicationFactory::class);

        $this->assertInstanceOf(
            ApplicationFactory::class,
            $applicationFactory,
        );

        $application = $applicationFactory->create(
            registry: $registry,
        );

        $requestFactory = $container->get(
            ServerRequestFactoryInterface::class,
        );

        $this->assertInstanceOf(
            ServerRequestFactoryInterface::class,
            $requestFactory,
        );

        $request = $requestFactory->createServerRequest(
            'GET',
            '/api/humidity',
        );

        $response = $application->handle($request);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertSame(
            '[]',
            (string) $response->getBody(),
        );
    }

    /**
     * Generates an HTTP module and loads its generated PHP files.
     *
     * Each module is generated in an isolated temporary directory.
     * Callers must provide a unique module name to prevent class
     * declaration conflicts within the same PHP process.
     *
     * @param string $name Module name.
     * @param bool $attributes Enable attribute-based route discovery.
     */
    private function generateAndLoadHttpModule(
        string $name,
        bool $attributes = false,
    ): void {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $result = $generator->generateFiles(
            name: $name,
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
                attributes: $attributes,
            ),
        );

        foreach ($result->paths() as $path) {
            require_once $path;
        }
    }
}
