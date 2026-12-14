<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http;

use NomadRelay\Exception\Http\MiddlewareDelegationException;
use NomadRelay\Http\MiddlewareRequestHandler;
use NomadRelay\Http\SingleUseRequestHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

#[CoversClass(MiddlewareRequestHandler::class)]
final class MiddlewareRequestHandlerTest extends TestCase
{
    public function testDelegatesRequestToMiddleware(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $response = $factory->createResponse(200);

        $next = $this->createStub(RequestHandlerInterface::class);

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware
            ->expects($this->once())
            ->method('process')
            ->with(
                $this->identicalTo($request),
                $this->isInstanceOf(SingleUseRequestHandler::class),
            )
            ->willReturn($response);

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->assertSame(
            $response,
            $handler->handle($request),
        );
    }

    public function testAllowsMiddlewareToDelegateToNextHandler(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $response = $factory->createResponse(200)
            ->withBody($factory->createStream('Next handler response'));

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($response);

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willReturnCallback(
                static fn (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface => $handler->handle($request),
            );

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->assertSame(
            $response,
            $handler->handle($request),
        );
    }

    public function testAllowsMiddlewareToShortCircuitRequest(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $response = $factory->createResponse(403)
            ->withBody($factory->createStream('Forbidden'));

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->never())
            ->method('handle');

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willReturn($response);

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->assertSame(
            $response,
            $handler->handle($request),
        );
    }

    public function testAllowsMiddlewareToModifyRequest(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $response = $factory->createResponse(200);

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->once())
            ->method('handle')
            ->with($this->callback(
                static fn (ServerRequestInterface $request): bool =>
                    $request->getAttribute('request_id') === 'nomad-123',
            ))
            ->willReturn($response);

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willReturnCallback(
                static fn (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface => $handler->handle(
                    $request->withAttribute('request_id', 'nomad-123'),
                ),
            );

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->assertSame(
            $response,
            $handler->handle($request),
        );

        $this->assertNull($request->getAttribute('request_id'));
    }

    public function testAllowsMiddlewareToModifyResponse(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $originalResponse = $factory->createResponse(200)
            ->withBody($factory->createStream('OK'));

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($originalResponse);

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willReturnCallback(
                static fn (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface => $handler
                    ->handle($request)
                    ->withHeader('X-Request-ID', 'nomad-123'),
            );

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $response = $handler->handle($request);

        $this->assertSame(
            'nomad-123',
            $response->getHeaderLine('X-Request-ID'),
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('OK', (string) $response->getBody());

        $this->assertFalse(
            $originalResponse->hasHeader('X-Request-ID'),
        );
    }

    public function testPropagatesMiddlewareException(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $exception = new RuntimeException('Middleware failure.');

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->never())
            ->method('handle');

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willThrowException($exception);

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->expectExceptionObject($exception);

        $handler->handle($request);
    }

    public function testPropagatesNextHandlerException(): void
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

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willReturnCallback(
                static fn (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface => $handler->handle($request),
            );

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->expectExceptionObject($exception);

        $handler->handle($request);
    }

    public function testExecutesMiddlewareChainInOrder(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $executionOrder = [];

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturnCallback(
                static function () use (
                    &$executionOrder,
                    $response,
                ): ResponseInterface {
                    $executionOrder[] = 'handler';

                    return $response;
                },
            );

        $middlewareA = $this->createStub(MiddlewareInterface::class);

        $middlewareA
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ) use (&$executionOrder): ResponseInterface {
                    $executionOrder[] = 'A.before';

                    $response = $handler->handle($request);

                    $executionOrder[] = 'A.after';

                    return $response;
                },
            );

        $middlewareB = $this->createStub(MiddlewareInterface::class);

        $middlewareB
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ) use (&$executionOrder): ResponseInterface {
                    $executionOrder[] = 'B.before';

                    $response = $handler->handle($request);

                    $executionOrder[] = 'B.after';

                    return $response;
                },
            );

        $handler = new MiddlewareRequestHandler(
            $middlewareA,
            new MiddlewareRequestHandler(
                $middlewareB,
                $next,
            ),
        );

        $this->assertSame(
            $response,
            $handler->handle($request),
        );

        $this->assertSame(
            [
                'A.before',
                'B.before',
                'handler',
                'B.after',
                'A.after',
            ],
            $executionOrder,
        );
    }

    public function testRejectsMultipleMiddlewareDelegations(): void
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

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface {
                    $handler->handle($request);

                    return $handler->handle($request);
                },
            );

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->expectException(
            MiddlewareDelegationException::class,
        );

        $handler->handle($request);
    }

    public function testIsolatesDelegationBetweenRequests(): void
    {
        $factory = new Psr17Factory();

        $firstRequest = $factory->createServerRequest('GET', '/first');
        $secondRequest = $factory->createServerRequest('GET', '/second');

        $firstResponse = $factory->createResponse(200);
        $secondResponse = $factory->createResponse(201);

        $next = $this->createMock(RequestHandlerInterface::class);

        $next
            ->expects($this->exactly(2))
            ->method('handle')
            ->willReturnMap([
                [$firstRequest, $firstResponse],
                [$secondRequest, $secondResponse],
            ]);

        $middleware = $this->createStub(MiddlewareInterface::class);

        $middleware
            ->method('process')
            ->willReturnCallback(
                static fn (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface => $handler->handle($request),
            );

        $handler = new MiddlewareRequestHandler(
            $middleware,
            $next,
        );

        $this->assertSame(
            $firstResponse,
            $handler->handle($firstRequest),
        );

        $this->assertSame(
            $secondResponse,
            $handler->handle($secondRequest),
        );
    }
}
