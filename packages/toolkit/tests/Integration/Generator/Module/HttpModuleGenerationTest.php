<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator\Module;

use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use NomadRelay\Toolkit\Tests\Support\Trait\HttpTestTrait;
use Random\RandomException;
use ReflectionClass;
use ReflectionException;
use Symfony\Component\Filesystem\Path;
use Twig\Error\Error;

/**
 * Tests module generation using the bundled PHP template.
 */
final class HttpModuleGenerationTest extends GeneratorIntegrationTestCase
{
    use HttpTestTrait;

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

        $this->loadFixtures($controllerPath, $path);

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

    /**
     * Verifies automatic controller discovery for a generated
     * attribute-based HTTP module.
     */
    public function testGeneratesAttributeBasedHttpModule(): void
    {
        $generated = $this->generateAndLoadHttpModule(
            name: 'Forecast',
            attributes: true,
        );

        $container = new ContainerFactory()->create();

        $module = $container->get($generated['module']);

        $this->assertInstanceOf(AbstractHttpModule::class, $module);

        $reflection = new ReflectionClass($module);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isInstantiable());

        $attributes = $reflection->getAttributes(
            DiscoverControllers::class,
        );

        $this->assertCount(1, $attributes);

        $this->assertInstanceOf(
            DiscoverControllers::class,
            $attributes[0]->newInstance(),
        );

        $module->load();

        $this->assertSame([], [...$module->routes()]);

        $router = $this->createModuleRouter($container, $module);

        $routes = $router->routes();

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

        $this->loadFixture($controllerPath);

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
}
