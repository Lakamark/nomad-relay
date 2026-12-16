<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\InvalidModuleException;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Container\TestNotFoundException;
use NomadRelay\Tests\Fixtures\Modules\AnotherTestModule;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use stdClass;

#[CoversClass(ModuleLoaderFactory::class)]
final class ModuleLoaderFactoryTest extends TestCase
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function testCreatesALoaderFromAnEnabledModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [$definition],
            enabledModuleIds: [$definition->id],
        );

        $module = new TestModule();

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with(TestModule::class)
            ->willReturn($module);

        $factory = new ModuleLoaderFactory($container);
        $loader = $factory->create($registry);

        $this->assertSame([$module], $loader->modules());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testCreatesAnEmptyLoaderFromAnEmptyRegistry(): void
    {
        $registry = new ModuleRegistry();

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->never())
            ->method('get');

        $factory = new ModuleLoaderFactory($container);
        $loader = $factory->create($registry);

        $this->assertSame([], $loader->modules());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testIgnoresDisabledModules(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->never())
            ->method('get');

        $factory = new ModuleLoaderFactory($container);
        $loader = $factory->create($registry);

        $this->assertSame([], $loader->modules());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testResolvesModulesInRegistrationOrder(): void
    {
        $system = new ModuleDefinition(
            id: 'nomadrelay.system',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $clock = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: AnotherTestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [$system, $clock],
            enabledModuleIds: [$clock->id, $system->id],
        );

        $first = new TestModule();
        $second = new AnotherTestModule();

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->exactly(2))
            ->method('get')
            ->willReturnMap([
                [TestModule::class, $first],
                [AnotherTestModule::class, $second],
            ]);

        $factory = new ModuleLoaderFactory($container);
        $loader = $factory->create($registry);

        $this->assertSame(
            [$first, $second],
            $loader->modules(),
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsAnInvalidModuleResolvedByTheContainer(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [$definition],
            enabledModuleIds: [$definition->id],
        );

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with(TestModule::class)
            ->willReturn(new stdClass());

        $factory = new ModuleLoaderFactory($container);

        $this->expectException(InvalidModuleException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Container entry "%s" for module "%s" must implement %s. Received %s.',
            TestModule::class,
            $definition->id,
            ModuleInterface::class,
            stdClass::class,
        ));

        $factory->create($registry);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testPropagatesContainerResolutionFailure(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [$definition],
            enabledModuleIds: [$definition->id],
        );

        $cause = new TestNotFoundException('Module entry not found.');

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with(TestModule::class)
            ->willThrowException($cause);

        $factory = new ModuleLoaderFactory($container);

        try {
            $factory->create($registry);
        } catch (NotFoundExceptionInterface $exception) {
            $this->assertSame($cause, $exception);

            return;
        }

        $this->fail('Expected a NotFoundExceptionInterface.');
    }
}
