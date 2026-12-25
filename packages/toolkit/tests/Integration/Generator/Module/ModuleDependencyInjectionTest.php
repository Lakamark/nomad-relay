<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator\Module;

use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Modules\AbstractHttpModule;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use NomadRelay\Toolkit\Tests\Support\Trait\HttpTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

/**
 * Tests dependency injection for generated HTTP modules.
 *
 * Verifies that generated modules receive the controller
 * instance resolved by the Core dependency injection container.
 */
final class ModuleDependencyInjectionTest extends GeneratorIntegrationTestCase
{
    use HttpTestTrait;

    /**
     * Verifies controller injection for each routing strategy.
     *
     * @param class-string<ModuleInterface> $expectedModuleType
     */
    #[DataProvider('httpModuleProvider')]
    public function testModuleReceivesControllerFromContainer(
        string $name,
        bool $attributes,
        string $expectedModuleType,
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

        $controllerClass = sprintf(
            'NomadRelayGenerated\\Http\\%s\\Controller\\%sController',
            $name,
            $name,
        );

        $container = new ContainerFactory()->create();

        $module = $container->get($moduleClass);
        $controller = $container->get($controllerClass);

        $this->assertInstanceOf($expectedModuleType, $module);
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
