<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Modules;

use NomadRelay\Exception\Module\BuiltInModuleRemovalException;
use NomadRelay\Exception\Module\DuplicateModuleIdentifierException;
use NomadRelay\Exception\Module\ModuleNotRegisteredException;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionException;

#[CoversClass(ModuleRegistry::class)]
final class ModuleRegistryTest extends TestCase
{
    /**
     * @throws ReflectionException
     */
    public function testCanRegisterAndFindAModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);

        $this->assertSame(
            $definition,
            $registry->find($definition->id),
        );
    }

    public function testReturnsNullForAnUnregisteredModule(): void
    {
        $registry = new ModuleRegistry();

        $this->assertNull($registry->find('lakamark.unknown'));
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsDefinitionsInRegistrationOrder(): void
    {
        $system = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $clock = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($system);
        $registry->register($clock);

        $this->assertSame(
            [$system, $clock],
            $registry->definitions(),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testCommunityModuleCannotReplaceABuiltInModule(): void
    {
        $builtIn = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $community = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($builtIn);

        try {
            $registry->register($community);
        } catch (DuplicateModuleIdentifierException $exception) {
            $this->assertSame(
                'Module identifier "nomadrelay.system" is already registered.',
                $exception->getMessage(),
            );

            $this->assertSame(
                $builtIn,
                $registry->find($builtIn->id),
            );

            return;
        }

        $this->fail('Expected a DuplicateModuleIdentifierException.');
    }

    /**
     * @throws ReflectionException
     */
    public function testCannotUnregisterABuiltInModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);

        try {
            $registry->unregister($definition->id);
        } catch (BuiltInModuleRemovalException $exception) {
            $this->assertSame(
                'Built-in module "nomadrelay.system" cannot be removed.',
                $exception->getMessage(),
            );

            $this->assertSame(
                $definition,
                $registry->find($definition->id),
            );

            return;
        }

        $this->fail('Expected a BuiltInModuleRemovalException.');
    }

    /**
     * @throws ReflectionException
     */
    public function testCanUnregisterACommunityModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);
        $registry->unregister($definition->id);

        $this->assertNull($registry->find($definition->id));
        $this->assertSame([], $registry->definitions());
    }

    /**
     * @throws ReflectionException
     */
    public function testRegisteredModuleIsDisabledByDefault(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);

        $this->assertFalse($registry->isEnabled($definition->id));
    }

    /**
     * @throws ReflectionException
     */
    public function testCanEnableARegisteredModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);
        $registry->enable($definition->id);

        $this->assertTrue($registry->isEnabled($definition->id));
        $this->assertSame($definition, $registry->find($definition->id));
    }

    /**
     * @throws ReflectionException
     */
    public function testCanDisableAnEnabledModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);
        $registry->enable($definition->id);
        $registry->disable($definition->id);

        $this->assertFalse($registry->isEnabled($definition->id));
        $this->assertSame($definition, $registry->find($definition->id));
    }

    public function testCannotEnableAnUnregisteredModule(): void
    {
        $registry = new ModuleRegistry();
        $id = 'lakamark.unknown';

        try {
            $registry->enable($id);
        } catch (ModuleNotRegisteredException $exception) {
            $this->assertSame(
                'Module "lakamark.unknown" is not registered.',
                $exception->getMessage(),
            );

            $this->assertFalse($registry->isEnabled($id));
            $this->assertNull($registry->find($id));

            return;
        }

        $this->fail('Expected a ModuleNotRegisteredException.');
    }

    /**
     * @throws ReflectionException
     */
    public function testReregisteringARemovedModuleDoesNotRestoreItsActivation(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);
        $registry->enable($definition->id);

        $registry->unregister($definition->id);

        $this->assertFalse($registry->isEnabled($definition->id));
        $this->assertNull($registry->find($definition->id));

        $registry->register($definition);

        $this->assertFalse($registry->isEnabled($definition->id));
        $this->assertSame($definition, $registry->find($definition->id));
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsEnabledDefinitionsInRegistrationOrder(): void
    {
        $system = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $clock = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $weather = new ModuleDefinition(
            id: 'lakamark.weather',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($system);
        $registry->register($clock);
        $registry->register($weather);

        $registry->enable($clock->id);
        $registry->enable($system->id);

        $this->assertSame(
            [$system, $clock],
            $registry->enabledDefinitions(),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testCreatesARegistryFromDefinitions(): void
    {
        $system = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $clock = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [$system, $clock],
            enabledModuleIds: [$clock->id],
        );

        $this->assertSame([$system, $clock], $registry->definitions());
        $this->assertSame([$clock], $registry->enabledDefinitions());
        $this->assertFalse($registry->isEnabled($system->id));
        $this->assertTrue($registry->isEnabled($clock->id));
    }

    /**
     * @throws ReflectionException
     */
    public function testCannotCreateARegistryWithDuplicateIdentifiers(): void
    {
        $builtIn = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $community = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $this->expectException(DuplicateModuleIdentifierException::class);
        $this->expectExceptionMessageIs(
            'Module identifier "nomadrelay.system" is already registered.',
        );

        ModuleRegistry::fromDefinitions(
            definitions: [$builtIn, $community],
            enabledModuleIds: [],
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testCannotCreateARegistryWithAnUnknownEnabledModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $this->expectException(ModuleNotRegisteredException::class);
        $this->expectExceptionMessageIs(
            'Module "lakamark.unknown" is not registered.',
        );

        ModuleRegistry::fromDefinitions(
            definitions: [$definition],
            enabledModuleIds: ['lakamark.unknown'],
        );
    }
}
