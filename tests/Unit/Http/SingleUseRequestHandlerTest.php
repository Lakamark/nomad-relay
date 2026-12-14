<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http;

use NomadRelay\Exception\Http\MiddlewareDelegationException;
use NomadRelay\Http\SingleUseRequestHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

#[CoversClass(SingleUseRequestHandler::class)]
final class SingleUseRequestHandlerTest extends TestCase
{
    public function testRejectsSecondDelegation(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($response);

        $handler = new SingleUseRequestHandler($next);

        $this->assertSame(
            $response,
            $handler->handle($request),
        );

        $this->expectException(
            MiddlewareDelegationException::class,
        );

        $handler->handle($request);
    }

    public function testRejectsSecondDelegationAfterFailure(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $exception = new RuntimeException('Next handler failure.');

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willThrowException($exception);

        $handler = new SingleUseRequestHandler($next);

        try {
            $handler->handle($request);

            $this->fail('The original exception was not propagated.');
        } catch (RuntimeException $cause) {
            $this->assertSame($exception, $cause);
        }

        $this->expectException(
            MiddlewareDelegationException::class,
        );

        $handler->handle($request);
    }

    public function testRejectsReentrantDelegation(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $next = $this->createMock(RequestHandlerInterface::class);

        $handler = new SingleUseRequestHandler($next);

        $next
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturnCallback(
                static fn (
                    ServerRequestInterface $request,
                ): ResponseInterface => $handler->handle($request),
            );

        $this->expectException(
            MiddlewareDelegationException::class,
        );

        $handler->handle($request);
    }
}
