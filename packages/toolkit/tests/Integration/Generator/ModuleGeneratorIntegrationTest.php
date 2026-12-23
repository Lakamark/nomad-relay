<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator;

use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Generator\ModuleGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\ModuleIntegrationTestCase;
use Random\RandomException;
use ReflectionClass;
use ReflectionException;
use Symfony\Component\Filesystem\Path;
use Twig\Error\Error;

/**
 * Tests module generation using the bundled PHP template.
 */
final class ModuleGeneratorIntegrationTest extends ModuleIntegrationTestCase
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
}
