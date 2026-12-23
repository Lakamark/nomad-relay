<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator;

use NomadRelay\Application\ApplicationFactory;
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

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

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

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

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

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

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
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $path = $generator->generate(
            name: 'Forecast',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
                attributes: true,
            ),
        );

        $this->assertFileExists($path);

        require_once $path;

        $className = 'NomadRelayGenerated\\Http\\Forecast\\ForecastModule';

        if (!class_exists($className, false)) {
            $this->fail(sprintf(
                'Generated module class "%s" does not exist.',
                $className,
            ));
        }

        $module = new $className();

        $this->assertInstanceOf(
            AbstractHttpModule::class,
            $module,
        );

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $module->load();

        $this->assertSame([], [...$module->routes()]);
    }

    public function testGeneratesHttpModuleWithController(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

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

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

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
        $directory = $this->filesystem->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $generator->generateFiles(
            name: 'ForecastApi',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        $modulePath = Path::join(
            $directory,
            'ForecastApi',
            'ForecastApiModule.php',
        );

        $controllerPath = Path::join(
            $directory,
            'ForecastApi',
            'Controller',
            'ForecastApiController.php',
        );

        require_once $controllerPath;
        require_once $modulePath;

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
        $directory = $this->filesystem->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $generator->generateFiles(
            name: 'Radar',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        $modulePath = Path::join(
            $directory,
            'Radar',
            'RadarModule.php',
        );

        $controllerPath = Path::join(
            $directory,
            'Radar',
            'Controller',
            'RadarController.php',
        );

        require_once $controllerPath;
        require_once $modulePath;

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
        $directory = $this->filesystem->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $generator->generateFiles(
            name: 'Station',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        $modulePath = Path::join(
            $directory,
            'Station',
            'StationModule.php',
        );

        $controllerPath = Path::join(
            $directory,
            'Station',
            'Controller',
            'StationController.php',
        );

        require_once $controllerPath;
        require_once $modulePath;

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
        $directory = $this->filesystem->createTemporaryDirectory();

        $templateDirectory = Path::join(
            dirname(__DIR__, 3),
            'templates',
            'module',
        );

        $twig = $this->twig->createEnvironment(
            new FilesystemLoader($templateDirectory),
        );

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $result = $generator->generateFiles(
            name: 'Sensor',
            baseDirectory: $directory,
            baseNamespace: 'NomadRelayGenerated\\Http',
            options: new ModuleGenerationOptions(
                http: true,
            ),
        );

        foreach ($result->paths() as $path) {
            require_once $path;
        }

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
}
