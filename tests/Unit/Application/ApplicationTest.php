<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\Application;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Kernel\KernelAlreadyBootedException;
use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Kernel;
use NomadRelay\Kernel\KernelState;
use NomadRelay\Modules\ModuleLoader;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

#[CoversClass(Application::class)]
final class ApplicationTest extends TestCase
{
    public function testBootsKernel(): void
    {
        $kernel = new Kernel(new ModuleLoader([]));

        $handler = $this->createStub(
            RequestHandlerInterface::class,
        );

        $application = new Application(
            $kernel,
            $handler,
        );

        $this->assertSame(
            KernelState::Pending,
            $kernel->state(),
        );

        $application->boot();

        $this->assertSame(
            KernelState::Booted,
            $kernel->state(),
        );
    }

    public function testPropagatesKernelBootFailure(): void
    {
        $cause = new RuntimeException('Module startup failed.');

        $module = $this->createMock(ModuleInterface::class);

        $module
            ->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $kernel = new Kernel(new ModuleLoader([$module]));

        $handler = $this->createStub(
            RequestHandlerInterface::class,
        );

        $application = new Application(
            $kernel,
            $handler,
        );

        try {
            $application->boot();

            $this->fail('Expected a module load exception.');
        } catch (ModuleLoadException $exception) {
            $this->assertSame(
                $cause,
                $exception->getPrevious(),
            );

            $this->assertFalse($kernel->isBooted());
        }
    }

    public function testRejectsRepeatedBoot(): void
    {
        $kernel = new Kernel(new ModuleLoader([]));

        $handler = $this->createStub(
            RequestHandlerInterface::class,
        );

        $application = new Application(
            $kernel,
            $handler,
        );

        $application->boot();

        $this->expectException(
            KernelAlreadyBootedException::class,
        );

        $application->boot();
    }

    public function testDelegatesHttpRequestToHandler(): void
    {
        $kernel = new Kernel(new ModuleLoader([]));

        $factory = new Psr17Factory();

        $request = $factory->createServerRequest(
            'GET',
            '/api/status',
        );

        $response = $factory->createResponse(200);

        $handler = $this->createMock(
            RequestHandlerInterface::class,
        );

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($this->identicalTo($request))
            ->willReturn($response);

        $application = new Application(
            $kernel,
            $handler,
        );

        $this->assertSame(
            $response,
            $application->handle($request),
        );
    }

    public function testPropagatesHttpHandlerException(): void
    {
        $kernel = new Kernel(new ModuleLoader([]));

        $factory = new Psr17Factory();

        $request = $factory->createServerRequest(
            'GET',
            '/api/status',
        );

        $cause = new RuntimeException('HTTP handler failed.');

        $handler = $this->createMock(
            RequestHandlerInterface::class,
        );

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($this->identicalTo($request))
            ->willThrowException($cause);

        $application = new Application(
            $kernel,
            $handler,
        );

        try {
            $application->handle($request);

            $this->fail('Expected an HTTP handler exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($cause, $exception);
        }
    }
}
