<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Kernel;
use NomadRelay\Modules\ModuleLoader;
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
}
