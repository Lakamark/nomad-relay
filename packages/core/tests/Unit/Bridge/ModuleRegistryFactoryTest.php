<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Bridge;

use NomadRelay\Bridge\ModuleRegistryFactory;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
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
     * Verifies that malformed module configurations are rejected
     * before module definitions are constructed.
     *
     * @param array<array-key, mixed> $configuration Invalid module configuration.
     * @param string $expectedMessage Expected validation message.
     */
    #[DataProvider('invalidModuleConfigurationProvider')]
    public function testRejectsInvalidModuleConfiguration(
        array $configuration,
        string $expectedMessage,
    ): void {
        $factory = new ModuleRegistryFactory();

        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs($expectedMessage);

        $factory->create($configuration);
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

    /**
     * Provides malformed module configurations covering invalid
     * identifiers, missing fields and incompatible field types.
     *
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function invalidModuleConfigurationProvider(): iterable
    {
        $id = 'lakamark.weather';

        $valid = [
            'class' => TestModule::class,
            'origin' => ModuleOrigin::Community,
            'enabled' => true,
        ];

        yield 'integer module identifier' => [
            [42 => $valid],
            'Module identifiers must be strings.',
        ];

        yield 'string instead of module configuration' => [
            [$id => 'invalid'],
            "Module $id configuration must be an array.",
        ];

        yield 'null instead of module configuration' => [
            [$id => null],
            "Module $id configuration must be an array.",
        ];

        yield 'missing module class' => [
            [
                $id => [
                    'origin' => ModuleOrigin::Community,
                    'enabled' => true,
                ],
            ],
            "Module $id requires a class name.",
        ];

        yield 'integer module class' => [
            [$id => array_replace($valid, ['class' => 42])],
            "Module $id requires a class name.",
        ];

        yield 'null module class' => [
            [$id => array_replace($valid, ['class' => null])],
            "Module $id requires a class name.",
        ];

        yield 'missing module origin' => [
            [
                $id => [
                    'class' => TestModule::class,
                    'enabled' => true,
                ],
            ],
            "Module $id requires a valid origin.",
        ];

        yield 'string instead of ModuleOrigin' => [
            [$id => array_replace($valid, ['origin' => 'community'])],
            "Module $id requires a valid origin.",
        ];

        yield 'null module origin' => [
            [$id => array_replace($valid, ['origin' => null])],
            "Module $id requires a valid origin.",
        ];

        yield 'missing enabled flag' => [
            [
                $id => [
                    'class' => TestModule::class,
                    'origin' => ModuleOrigin::Community,
                ],
            ],
            "Module $id requires a boolean enabled flag.",
        ];

        yield 'integer enabled flag' => [
            [$id => array_replace($valid, ['enabled' => 1])],
            "Module $id requires a boolean enabled flag.",
        ];

        yield 'string enabled flag' => [
            [$id => array_replace($valid, ['enabled' => 'false'])],
            "Module $id requires a boolean enabled flag.",
        ];

        yield 'null enabled flag' => [
            [$id => array_replace($valid, ['enabled' => null])],
            "Module $id requires a boolean enabled flag.",
        ];
    }
}
