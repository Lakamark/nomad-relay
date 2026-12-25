<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator\Module;

use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use NomadRelay\Toolkit\Tests\Support\Trait\HttpTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionFunction;

/**
 * Tests dependency injection for generated HTTP modules.
 *
 * Verifies that explicit and automatically discovered routes
 * use the controller instance resolved by the Core container.
 */
final class ModuleDependencyInjectionTest extends GeneratorIntegrationTestCase
{
    use HttpTestTrait;

    /**
     * Verifies that the route handler is bound to the controller
     * instance resolved by the dependency injection container.
     *
     * @param class-string<ModuleInterface> $expectedModuleType
     */
    #[DataProvider('httpModuleProvider')]
    public function testRouteHandlerUsesControllerResolvedByContainer(
        string $name,
        bool $attributes,
        string $expectedModuleType,
    ): void {
        $generated = $this->generateAndLoadHttpModule(
            name: $name,
            attributes: $attributes,
        );

        $container = new ContainerFactory()->create();

        $module = $container->get($generated['module']);
        $controller = $container->get($generated['controller']);

        $this->assertInstanceOf($expectedModuleType, $module);
        $this->assertIsObject($controller);
        $this->assertSame($generated['controller'], $controller::class);

        $router = $this->createModuleRouter($container, $module);

        $routes = $router->routes();

        $this->assertCount(1, $routes);

        $handler = new ReflectionFunction($routes[0]->handler);

        $this->assertSame(
            $controller,
            $handler->getClosureThis(),
        );
    }

    /**
     * Provides module configurations and expected module contracts.
     *
     * @return iterable<string, array{string, bool, class-string<ModuleInterface>}>
     */
    public static function httpModuleProvider(): iterable
    {
        yield 'explicit routing' => [
            'ForecastApi',
            false,
            ModuleInterface::class,
        ];

        yield 'attribute-based routing' => [
            'Thermostat',
            true,
            AbstractHttpModule::class,
        ];
    }
}
