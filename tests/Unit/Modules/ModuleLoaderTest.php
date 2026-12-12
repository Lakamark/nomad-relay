<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\InvalidModuleException;
use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Modules\ModuleLoader;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

#[CoversClass(ModuleLoader::class)]
final class ModuleLoaderTest extends TestCase
{
    public function testReturnsModulesInProvidedOrder(): void
    {
        $first = new TestModule();
        $second = new TestModule();

        $loader = new ModuleLoader([$first, $second]);

        $this->assertSame(
            [$first, $second],
            $loader->modules(),
        );
    }

    public function testAcceptsAnEmptyModuleList(): void
    {
        $loader = new ModuleLoader([]);

        $this->assertSame([], $loader->modules());
    }

    public function testRejectsAnInvalidModuleInstance(): void
    {
        $this->expectException(InvalidModuleException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Module at index 1 must implement %s. Received %s.',
            ModuleInterface::class,
            stdClass::class,
        ));

        new ModuleLoader([
            new TestModule(),
            new stdClass(),
        ]);
    }

    public function testLoadsModulesInProvidedOrder(): void
    {
        $loaded = [];

        $first = $this->createMock(ModuleInterface::class);
        $first->expects($this->once())
            ->method('load')
            ->willReturnCallback(static function () use (&$loaded): void {
                $loaded[] = 'first';
            });

        $second = $this->createMock(ModuleInterface::class);
        $second->expects($this->once())
            ->method('load')
            ->willReturnCallback(static function () use (&$loaded): void {
                $loaded[] = 'second';
            });

        $loader = new ModuleLoader([$first, $second]);
        $loader->load();

        $this->assertSame(['first', 'second'], $loaded);
    }

    public function testWrapsAModuleLoadingFailure(): void
    {
        $cause = new RuntimeException('Module initialization failed.');

        $module = $this->createMock(ModuleInterface::class);
        $module->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $loader = new ModuleLoader([$module]);

        $this->expectException(ModuleLoadException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Failed to load module "%s".',
            $module::class,
        ));

        $loader->load();
    }

    public function testPreservesTheOriginalLoadingFailure(): void
    {
        $cause = new RuntimeException('Module initialization failed.');

        $module = $this->createMock(ModuleInterface::class);
        $module->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $loader = new ModuleLoader([$module]);

        try {
            $loader->load();
        } catch (ModuleLoadException $exception) {
            $this->assertSame($cause, $exception->getPrevious());

            return;
        }

        $this->fail('Expected a ModuleLoadException.');
    }

    public function testStopsLoadingModulesAfterTheFirstFailure(): void
    {
        $first = $this->createMock(ModuleInterface::class);
        $first->expects($this->once())
            ->method('load');

        $failing = $this->createMock(ModuleInterface::class);
        $failing->expects($this->once())
            ->method('load')
            ->willThrowException(
                new RuntimeException('Module initialization failed.'),
            );

        $last = $this->createMock(ModuleInterface::class);
        $last->expects($this->never())
            ->method('load');

        $loader = new ModuleLoader([$first, $failing, $last]);

        $this->expectException(ModuleLoadException::class);

        $loader->load();
    }
}
