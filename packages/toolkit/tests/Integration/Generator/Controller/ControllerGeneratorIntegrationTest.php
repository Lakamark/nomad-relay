<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator\Controller;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use NomadRelay\Toolkit\Tests\Support\Trait\HttpTestTrait;
use ReflectionMethod;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests controller generation using the bundled Twig templates
 * within existing Community modules.
 */
final class ControllerGeneratorIntegrationTest extends GeneratorIntegrationTestCase
{
    use HttpTestTrait;

    /**
     * Verifies that a controller can be added to an existing
     * module without modifying its original source code.
     */
    public function testGeneratesControllerInExistingModule(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $namespace = 'NomadRelayGenerated\\Controller';

        $modulePath = $this->createModuleGenerator()->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: $namespace,
        );

        $originalContents = file_get_contents($modulePath);

        $this->assertIsString($originalContents);

        $controllerPath = $this->createControllerGenerator()->generate(
            name: 'Forecast',
            moduleName: 'Weather',
            baseDirectory: $directory,
            baseNamespace: $namespace,
        );

        $expectedPath = Path::join(
            $directory,
            'Weather',
            'Controller',
            'ForecastController.php',
        );

        $this->assertSame($expectedPath, $controllerPath);
        $this->assertFileExists($controllerPath);

        $this->assertSame(
            $originalContents,
            file_get_contents($modulePath),
        );

        $this->loadFixture($controllerPath);

        $className = $namespace . '\\Weather\\Controller\\ForecastController';

        $this->assertTrue(class_exists($className, false));
    }

    /**
     * Verifies that a generated controller can be instantiated
     * and returns a valid JSON response.
     */
    public function testGeneratedControllerReturnsJsonResponse(): void
    {
        $className = $this->generateAndLoadController(
            moduleName: 'Climate',
            controllerName: 'History',
        );

        $controller = new $className();

        $handler = [$controller, 'index'];

        $this->assertIsCallable($handler);

        $request = Request::create('/api/climate/history', 'GET');

        $response = $handler($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('[]', $response->getContent());
        $this->assertSame(
            'application/json',
            $response->headers->get('Content-Type'),
        );
    }

    /**
     * Verifies that the generated controller can be resolved
     * automatically by the container provided by NomadRelay Core.
     */
    public function testGeneratedControllerCanBeResolvedFromContainer(): void
    {
        $className = $this->generateAndLoadController(
            moduleName: 'Sensor',
            controllerName: 'Reading',
        );

        $container = new ContainerFactory()->create();

        $controller = $container->get($className);

        $this->assertIsObject($controller);
        $this->assertSame($className, $controller::class);
        $this->assertTrue(is_callable([$controller, 'index']));
    }

    /**
     * Verifies that an additional controller declares a route
     * scoped to its parent module and controller name.
     */
    public function testGeneratedControllerDeclaresScopedRouteAttribute(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $namespace = 'NomadRelayGenerated\\Controller';

        $this->createModuleGenerator()->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: $namespace,
        );

        $controllerPath = $this->createControllerGenerator()->generate(
            name: 'History',
            moduleName: 'Weather',
            baseDirectory: $directory,
            baseNamespace: $namespace,
            options: new ControllerGenerationOptions(
                attributes: true,
            ),
        );

        $this->loadFixture($controllerPath);

        $className = $namespace . '\\Weather\\Controller\\HistoryController';

        $this->assertTrue(class_exists($className, false));

        $method = new ReflectionMethod(
            $className,
            'index',
        );

        $attributes = $method->getAttributes(Route::class);

        $this->assertCount(1, $attributes);

        $arguments = $attributes[0]->getArguments();

        $this->assertSame('weather.history.index', $arguments['name']);
        $this->assertSame('/api/weather/history', $arguments['path']);
        $this->assertSame(['GET'], $arguments['methods']);
    }
}
