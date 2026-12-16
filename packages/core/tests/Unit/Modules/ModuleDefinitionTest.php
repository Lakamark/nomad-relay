<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use stdClass;

#[CoversClass(ModuleDefinition::class)]
final class ModuleDefinitionTest extends TestCase
{
    /**
     * @throws ReflectionException
     */
    public function testAcceptsABuiltInModuleDefinition(): void
    {
        $definition = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $this->assertSame('nomadrelay.system', $definition->id);
        $this->assertSame(TestModule::class, $definition->moduleClass);
        $this->assertSame(ModuleOrigin::BuiltIn, $definition->origin);
    }

    public function testAcceptsACommunityModuleDefinition(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $this->assertSame('lakamark.clock', $definition->id);
        $this->assertSame(TestModule::class, $definition->moduleClass);
        $this->assertSame(ModuleOrigin::Community, $definition->origin);
    }

    public function testRejectsAnInvalidModuleIdentifier(): void
    {
        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs(
            'Invalid module identifier "system". Expected vendor.module.',
        );

        new ModuleDefinition(
            id: 'system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsAnIncompatibleModuleClass(): void
    {
        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Module class "%s" must be instantiable and implement %s.',
            stdClass::class,
            ModuleInterface::class,
        ));

        new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: stdClass::class,
            origin: ModuleOrigin::Community,
        );
    }
}
