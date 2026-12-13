<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http\Middleware;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Kernel\KernelBootFailedException;
use NomadRelay\Exception\Kernel\KernelBootInProgressException;
use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Http\Middleware\KernelBootMiddleware;
use NomadRelay\Kernel;
use NomadRelay\Kernel\KernelState;
use NomadRelay\Modules\ModuleLoader;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

#[CoversClass(KernelBootMiddleware::class)]
final class KernelBootMiddlewareTest extends TestCase
{
    public function testBootsKernelBeforeDelegatingRequest(): void
    {
        $kernel = new Kernel(new ModuleLoader([]));

        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturnCallback(
                function (
                    ServerRequestInterface $receivedRequest,
                ) use (
                    $kernel,
                    $request,
                    $response
                ): ResponseInterface {
                    $this->assertTrue($kernel->isBooted());
                    $this->assertSame($request, $receivedRequest);

                    return $response;
                },
            );

        $this->assertFalse($kernel->isBooted());

        $middleware = new KernelBootMiddleware($kernel);

        $result = $middleware->process($request, $handler);

        $this->assertSame($response, $result);
    }

    public function testDelegatesRequestWhenKernelIsAlreadyBooted(): void
    {
        $kernel = new Kernel(new ModuleLoader([]));
        $kernel->boot();

        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($this->identicalTo($request))
            ->willReturn($response);

        $middleware = new KernelBootMiddleware($kernel);

        $result = $middleware->process($request, $handler);

        $this->assertSame($response, $result);
        $this->assertTrue($kernel->isBooted());
    }

    public function testHandlesMultipleRequestsWithoutRebootingKernel(): void
    {
        $kernel = new Kernel(new ModuleLoader([]));

        $factory = new Psr17Factory();

        $firstRequest = $factory->createServerRequest('GET', '/first');
        $secondRequest = $factory->createServerRequest('GET', '/second');

        $firstResponse = $factory->createResponse(200);
        $secondResponse = $factory->createResponse(204);

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->exactly(2))
            ->method('handle')
            ->willReturnOnConsecutiveCalls(
                $firstResponse,
                $secondResponse,
            );

        $middleware = new KernelBootMiddleware($kernel);

        $firstResult = $middleware->process($firstRequest, $handler);

        $this->assertTrue($kernel->isBooted());
        $this->assertSame($firstResponse, $firstResult);

        $secondResult = $middleware->process($secondRequest, $handler);

        $this->assertSame($secondResponse, $secondResult);
    }

    public function testDoesNotDelegateRequestWhenKernelBootFails(): void
    {
        $cause = new RuntimeException('Module loading failed.');

        $module = $this->createMock(ModuleInterface::class);

        $module
            ->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $kernel = new Kernel(new ModuleLoader([$module]));

        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $middleware = new KernelBootMiddleware($kernel);

        $this->expectException(ModuleLoadException::class);

        $middleware->process($request, $handler);
    }

    public function testDoesNotRetryBootAfterKernelFailure(): void
    {
        $cause = new RuntimeException('Module loading failed.');

        $module = $this->createMock(ModuleInterface::class);

        $module
            ->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $kernel = new Kernel(new ModuleLoader([$module]));

        $factory = new Psr17Factory();

        $firstRequest = $factory->createServerRequest('GET', '/first');
        $secondRequest = $factory->createServerRequest('GET', '/second');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $middleware = new KernelBootMiddleware($kernel);

        try {
            $middleware->process($firstRequest, $handler);

            $this->fail('Expected the kernel boot to fail.');
        } catch (ModuleLoadException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
        }

        $this->assertSame(KernelState::Failed, $kernel->state());

        $this->expectException(KernelBootFailedException::class);

        $middleware->process($secondRequest, $handler);
    }

    public function testRejectsRequestWhileKernelIsBooting(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $module = $this->createMock(ModuleInterface::class);

        $kernel = new Kernel(new ModuleLoader([$module]));

        $middleware = new KernelBootMiddleware($kernel);

        $module
            ->expects($this->once())
            ->method('load')
            ->willReturnCallback(
                function () use ($kernel, $middleware, $request, $handler): void {
                    $this->assertSame(
                        KernelState::Booting,
                        $kernel->state(),
                    );

                    try {
                        $middleware->process($request, $handler);

                        $this->fail('Expected the kernel to reject reentrant boot.');
                    } catch (KernelBootInProgressException) {
                        // The reentrant boot attempt was correctly rejected.
                    }
                },
            );

        $kernel->boot();

        $this->assertSame(KernelState::Booted, $kernel->state());
    }
}
