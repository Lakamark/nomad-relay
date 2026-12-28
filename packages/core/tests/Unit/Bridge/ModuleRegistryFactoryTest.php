<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Bridge;

use NomadRelay\Bridge\ModuleRegistryFactory;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies module registry construction from application configuration.
 */
#[CoversClass(ModuleRegistryFactory::class)]
final class ModuleRegistryFactoryTest extends TestCase
{
    /**
     * Verifies that registered modules preserve their configuration
     * and initial activation state.
     *
     * @param string $id Module identifier.
     * @param ModuleOrigin $origin Module origin.
     * @param bool $enabled Initial activation state.
     */
    #[DataProvider('moduleConfigurationProvider')]
    public function testCreatesRegistryFromModuleConfiguration(
        string $id,
        ModuleOrigin $origin,
        bool $enabled,
    ): void {
        $configuration = [
            $id => [
                'class' => TestModule::class,
                'origin' => $origin,
                'enabled' => $enabled,
            ],
        ];

        $factory = new ModuleRegistryFactory();

        $registry = $factory->create($configuration);

        $this->assertCount(1, $registry->definitions());

        $definition = $registry->find($id);

        $this->assertNotNull($definition);
        $this->assertSame($id, $definition->id);
        $this->assertSame(TestModule::class, $definition->moduleClass);
        $this->assertSame($origin, $definition->origin);
        $this->assertSame($enabled, $registry->isEnabled($id));
    }

    /**
     * Provides valid module configurations with different origins
     * and activation states.
     *
     * @return iterable<string, array{string, ModuleOrigin, bool}>
     */
    public static function moduleConfigurationProvider(): iterable
    {
        yield 'enabled built-in module' => [
            'nomadrelay.status',
            ModuleOrigin::BuiltIn,
            true,
        ];

        yield 'enabled community module' => [
            'lakamark.weather',
            ModuleOrigin::Community,
            true,
        ];

        yield 'disabled community module' => [
            'lakamark.clock',
            ModuleOrigin::Community,
            false,
        ];
    }
}
