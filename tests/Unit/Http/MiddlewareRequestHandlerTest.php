<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http;

use NomadRelay\Exception\Http\MiddlewareDelegationException;
use NomadRelay\Http\MiddlewareRequestHandler;
use NomadRelay\Http\SingleUseRequestHandler;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

#[CoversClass(MiddlewareRequestHandler::class)]
final class MiddlewareRequestHandlerTest extends TestBase
{
    use HttpAssertionTrait;

    public function testDelegatesRequestToMiddleware(): void
    {
        $request = $this->tools->createRequest('GET', '/');

        $response = $this->tools->createResponse(200);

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
        $request = $this->tools->createRequest('GET', '/');

        $response = $this->tools->createResponse(200)
            ->withBody($this->tools->httpFactory()->createStream('Next handler response'));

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
        $request = $this->tools->createRequest('GET', '/');

        $response = $this->tools->createResponse(403)
            ->withBody($this->tools->httpFactory()->createStream('Forbidden'));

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
        $request = $this->tools->createRequest('GET', '/');

        $response = $this->tools->createResponse(200);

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
        $request = $this->tools->createRequest('GET', '/');

        $originalResponse = $this->tools->createResponse(200)
            ->withBody($this->tools->httpFactory()->createStream('OK'));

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

        $this->assertHttpResponse($response, 200, 'OK');

        $this->assertFalse(
            $originalResponse->hasHeader('X-Request-ID'),
        );
    }

    public function testPropagatesMiddlewareException(): void
    {
        $request = $this->tools->createRequest('GET', '/');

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
        $request = $this->tools->createRequest('GET', '/');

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
        $request = $this->tools->createRequest('GET', '/');
        $response = $this->tools->createResponse(200);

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
        $request = $this->tools->createRequest('GET', '/');
        $response = $this->tools->createResponse(200);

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
        $firstRequest = $this->tools->createRequest('GET', '/first');
        $secondRequest = $this->tools->createRequest('GET', '/second');

        $firstResponse = $this->tools->createResponse(200);
        $secondResponse = $this->tools->createResponse(201);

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
