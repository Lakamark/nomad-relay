<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Kernel\KernelAlreadyBootedException;
use NomadRelay\Exception\Kernel\KernelBootFailedException;
use NomadRelay\Exception\Kernel\KernelBootInProgressException;
use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Kernel;
use NomadRelay\Kernel\KernelState;
use NomadRelay\Modules\ModuleLoader;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(Kernel::class)]
final class KernelTest extends TestCase
{
    public function testBootLoadsTheSelectedModules(): void
    {
        $module = $this->createMock(ModuleInterface::class);
        $module->expects($this->once())
            ->method('load');

        $loader = new ModuleLoader([$module]);
        $kernel = new Kernel($loader);

        $kernel->boot();
    }

    #[DoesNotPerformAssertions]
    public function testBootsWithoutModules(): void
    {
        $loader = new ModuleLoader([]);
        $kernel = new Kernel($loader);

        $kernel->boot();
    }

    public function testPropagatesModuleLoadingFailure(): void
    {
        $cause = new RuntimeException('Module initialization failed.');

        $module = $this->createMock(ModuleInterface::class);
        $module->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $loader = new ModuleLoader([$module]);
        $kernel = new Kernel($loader);

        try {
            $kernel->boot();
        } catch (ModuleLoadException $exception) {
            $this->assertSame($cause, $exception->getPrevious());

            return;
        }

        $this->fail('Expected a ModuleLoadException.');
    }

    public function testRejectsBootingAnAlreadyBootedKernel(): void
    {
        $module = $this->createMock(ModuleInterface::class);
        $module->expects($this->once())
            ->method('load');

        $loader = new ModuleLoader([$module]);
        $kernel = new Kernel($loader);

        $kernel->boot();

        $this->expectException(KernelAlreadyBootedException::class);
        $this->expectExceptionMessageIs('The kernel is already booted.');

        $kernel->boot();
    }

    public function testIsNotBootedInitially(): void
    {
        $loader = new ModuleLoader([]);
        $kernel = new Kernel($loader);

        $this->assertFalse($kernel->isBooted());
    }

    public function testIsBootedAfterSuccessfulBoot(): void
    {
        $loader = new ModuleLoader([new TestModule()]);
        $kernel = new Kernel($loader);

        $this->assertFalse($kernel->isBooted());

        $kernel->boot();

        $this->assertTrue($kernel->isBooted());
        $this->assertSame(KernelState::Booted, $kernel->state());
    }

    public function testRemainsNotBootedAfterLoadingFailure(): void
    {
        $cause = new RuntimeException('Module initialization failed.');

        $module = $this->createMock(ModuleInterface::class);
        $module->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $loader = new ModuleLoader([$module]);
        $kernel = new Kernel($loader);

        try {
            $kernel->boot();
        } catch (ModuleLoadException $exception) {
            $this->assertFalse($kernel->isBooted());
            $this->assertSame(KernelState::Failed, $kernel->state());
            $this->assertSame($cause, $exception->getPrevious());

            return;
        }

        $this->fail('Expected a ModuleLoadException.');
    }

    public function testRejectsBootingAgainAfterPartialFailure(): void
    {
        $first = $this->createMock(ModuleInterface::class);
        $first->expects($this->once())
            ->method('load');

        $cause = new RuntimeException('Module initialization failed.');

        $second = $this->createMock(ModuleInterface::class);
        $second->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $loader = new ModuleLoader([$first, $second]);
        $kernel = new Kernel($loader);

        try {
            $kernel->boot();
            $this->fail('Expected a ModuleLoadException.');
        } catch (ModuleLoadException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
            $this->assertFalse($kernel->isBooted());
        }

        $this->expectException(KernelBootFailedException::class);
        $this->expectExceptionMessageIs(
            'The kernel cannot boot again after a previous boot failure.',
        );

        $kernel->boot();
    }

    public function testRejectsRecursiveBoot(): void
    {
        $module = $this->createMock(ModuleInterface::class);

        $loader = new ModuleLoader([$module]);
        $kernel = new Kernel($loader);

        $observedState = null;
        $observedBooted = null;

        $module->expects($this->once())
            ->method('load')
            ->willReturnCallback(
                static function () use (
                    $kernel,
                    &$observedState,
                    &$observedBooted,
                ): void {
                    $observedState = $kernel->state();
                    $observedBooted = $kernel->isBooted();

                    $kernel->boot();
                },
            );

        try {
            $kernel->boot();
        } catch (ModuleLoadException $exception) {
            $cause = $exception->getPrevious();

            $this->assertInstanceOf(
                KernelBootInProgressException::class,
                $cause,
            );

            $this->assertSame(
                'The kernel is already booting.',
                $cause->getMessage(),
            );

            $this->assertSame(KernelState::Booting, $observedState);
            $this->assertFalse($observedBooted);

            $this->assertSame(KernelState::Failed, $kernel->state());
            $this->assertFalse($kernel->isBooted());

            return;
        }

        $this->fail('Expected a ModuleLoadException.');
    }

    public function testInitialStateIsPending(): void
    {
        $loader = new ModuleLoader([]);
        $kernel = new Kernel($loader);

        $this->assertSame(
            KernelState::Pending,
            $kernel->state(),
        );
    }
}
