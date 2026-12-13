<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http;

use NomadRelay\Exception\Http\InvalidMiddlewareException;
use NomadRelay\Http\HttpPipeline;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;
use stdClass;

#[CoversClass(HttpPipeline::class)]
final class HttpPipelineTest extends TestCase
{
    public function testDelegatesRequestWithoutMiddleware(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($this->identicalTo($request))
            ->willReturn($response);

        $pipeline = new HttpPipeline($handler);

        $result = $pipeline->handle($request);

        $this->assertSame($response, $result);
    }

    public function testExecutesMiddlewareBeforeTerminalHandler(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($this->identicalTo($request))
            ->willReturn($response);

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $next,
                ): ResponseInterface {
                    return $next->handle($request);
                },
            );

        $pipeline = new HttpPipeline($handler, [$middleware]);

        $result = $pipeline->handle($request);

        $this->assertSame($response, $result);
    }

    public function testExecutesMiddlewaresInDeclarationOrder(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $executionOrder = [];

        $middlewares = [];

        foreach (['A', 'B', 'C'] as $name) {
            $middleware = $this->createMock(MiddlewareInterface::class);

            $middleware
                ->expects($this->once())
                ->method('process')
                ->willReturnCallback(
                    static function (
                        ServerRequestInterface $request,
                        RequestHandlerInterface $next,
                    ) use (
                        $name,
                        &$executionOrder
                    ): ResponseInterface {
                        $executionOrder[] = $name . '.before';

                        $response = $next->handle($request);

                        $executionOrder[] = $name . '.after';

                        return $response;
                    },
                );

            $middlewares[] = $middleware;
        }

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                ) use (
                    &$executionOrder,
                    $response
                ): ResponseInterface {
                    $executionOrder[] = 'handler';

                    return $response;
                },
            );

        $pipeline = new HttpPipeline($handler, $middlewares);

        $result = $pipeline->handle($request);

        $this->assertSame($response, $result);

        $this->assertSame([
            'A.before',
            'B.before',
            'C.before',
            'handler',
            'C.after',
            'B.after',
            'A.after',
        ], $executionOrder);
    }

    public function testStopsPipelineWhenMiddlewareReturnsResponse(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(403);

        $firstMiddleware = $this->createMock(MiddlewareInterface::class);

        $firstMiddleware
            ->expects($this->once())
            ->method('process')
            ->willReturn($response);

        $secondMiddleware = $this->createMock(MiddlewareInterface::class);

        $secondMiddleware
            ->expects($this->never())
            ->method('process');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $pipeline = new HttpPipeline(
            $handler,
            [$firstMiddleware, $secondMiddleware],
        );

        $result = $pipeline->handle($request);

        $this->assertSame($response, $result);
    }

    public function testPropagatesRequestModificationsThroughPipeline(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $firstMiddleware = $this->createMock(MiddlewareInterface::class);

        $firstMiddleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $next,
                ): ResponseInterface {
                    return $next->handle(
                        $request->withAttribute('first', 'value-a'),
                    );
                },
            );

        $secondMiddleware = $this->createMock(MiddlewareInterface::class);

        $secondMiddleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $next,
                ): ResponseInterface {
                    $this->assertSame(
                        'value-a',
                        $request->getAttribute('first'),
                    );

                    return $next->handle(
                        $request->withAttribute('second', 'value-b'),
                    );
                },
            );

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturnCallback(
                function (
                    ServerRequestInterface $request,
                ) use ($response): ResponseInterface {
                    $this->assertSame(
                        'value-a',
                        $request->getAttribute('first'),
                    );

                    $this->assertSame(
                        'value-b',
                        $request->getAttribute('second'),
                    );

                    return $response;
                },
            );

        $pipeline = new HttpPipeline(
            $handler,
            [$firstMiddleware, $secondMiddleware],
        );

        $result = $pipeline->handle($request);

        $this->assertSame($response, $result);
        $this->assertSame([], $request->getAttributes());
    }

    public function testPropagatesResponseModificationsThroughPipeline(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $firstMiddleware = $this->createMock(MiddlewareInterface::class);

        $firstMiddleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $next,
                ): ResponseInterface {
                    $response = $next->handle($request);

                    $this->assertSame(
                        'value-b',
                        $response->getHeaderLine('X-Second'),
                    );

                    return $response->withHeader('X-First', 'value-a');
                },
            );

        $secondMiddleware = $this->createMock(MiddlewareInterface::class);

        $secondMiddleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $next,
                ): ResponseInterface {
                    return $next
                        ->handle($request)
                        ->withHeader('X-Second', 'value-b');
                },
            );

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturn($response);

        $pipeline = new HttpPipeline(
            $handler,
            [$firstMiddleware, $secondMiddleware],
        );

        $result = $pipeline->handle($request);

        $this->assertSame(200, $result->getStatusCode());
        $this->assertSame('value-a', $result->getHeaderLine('X-First'));
        $this->assertSame('value-b', $result->getHeaderLine('X-Second'));

        $this->assertFalse($response->hasHeader('X-First'));
        $this->assertFalse($response->hasHeader('X-Second'));
    }

    public function testPropagatesUnhandledExceptionFromTerminalHandler(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $cause = new RuntimeException('Unexpected handler failure.');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willThrowException($cause);

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $next,
                ): ResponseInterface {
                    return $next->handle($request);
                },
            );

        $pipeline = new HttpPipeline($handler, [$middleware]);

        $this->expectExceptionObject($cause);

        $pipeline->handle($request);
    }

    public function testPropagatesUnhandledExceptionFromMiddleware(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $cause = new RuntimeException('Unexpected middleware failure.');

        $firstMiddleware = $this->createMock(MiddlewareInterface::class);

        $firstMiddleware
            ->expects($this->once())
            ->method('process')
            ->willThrowException($cause);

        $secondMiddleware = $this->createMock(MiddlewareInterface::class);

        $secondMiddleware
            ->expects($this->never())
            ->method('process');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $pipeline = new HttpPipeline(
            $handler,
            [$firstMiddleware, $secondMiddleware],
        );

        $this->expectExceptionObject($cause);

        $pipeline->handle($request);
    }

    public function testReportsInvalidMiddlewareIndex(): void
    {
        $handler = $this->createStub(RequestHandlerInterface::class);

        $firstMiddleware = $this->createMock(MiddlewareInterface::class);

        $firstMiddleware
            ->expects($this->never())
            ->method('process');

        $lastMiddleware = $this->createMock(MiddlewareInterface::class);

        $lastMiddleware
            ->expects($this->never())
            ->method('process');

        $middlewares = [
            $firstMiddleware,
            new stdClass(),
            $lastMiddleware,
        ];

        $this->expectException(InvalidMiddlewareException::class);

        $this->expectExceptionMessageIs(
            'Middleware at index 1 must implement MiddlewareInterface.',
        );

        // @phpstan-ignore argument.type (Intentionally invalid middleware.)
        new HttpPipeline($handler, $middlewares);
    }

    public function testCanProcessMultipleRequests(): void
    {
        $factory = new Psr17Factory();

        $firstRequest = $factory->createServerRequest('GET', '/first');
        $secondRequest = $factory->createServerRequest('GET', '/second');

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware
            ->expects($this->exactly(2))
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $next,
                ): ResponseInterface {
                    return $next->handle(
                        $request->withAttribute(
                            'path',
                            $request->getUri()->getPath(),
                        ),
                    );
                },
            );

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->exactly(2))
            ->method('handle')
            ->willReturnCallback(
                function (
                    ServerRequestInterface $request,
                ) use ($factory): ResponseInterface {
                    $path = $request->getAttribute('path');

                    $this->assertIsString($path);

                    return $factory
                        ->createResponse(200)
                        ->withHeader('X-Path', $path);
                },
            );

        $pipeline = new HttpPipeline($handler, [$middleware]);

        $firstResponse = $pipeline->handle($firstRequest);
        $secondResponse = $pipeline->handle($secondRequest);

        $this->assertSame(
            '/first',
            $firstResponse->getHeaderLine('X-Path'),
        );

        $this->assertSame(
            '/second',
            $secondResponse->getHeaderLine('X-Path'),
        );

        $this->assertSame([], $firstRequest->getAttributes());
        $this->assertSame([], $secondRequest->getAttributes());
    }

    /**
     * @param list<int|string> $keys
     */
    #[DataProvider('invalidMiddlewareCollectionProvider')]
    public function testRejectsInvalidMiddlewareCollection(
        array $keys,
    ): void {
        $handler = $this->createStub(RequestHandlerInterface::class);
        $middleware = $this->createStub(MiddlewareInterface::class);

        $middlewares = [];

        foreach ($keys as $key) {
            $middlewares[$key] = $middleware;
        }

        $this->expectException(InvalidMiddlewareException::class);

        $this->expectExceptionMessageIs(
            'Middleware collection must be a list.',
        );

        // @phpstan-ignore argument.type (Intentionally invalid collection structure.)
        new HttpPipeline($handler, $middlewares);
    }

    #[DataProvider('invalidMiddlewareProvider')]
    public function testRejectsInvalidMiddleware(mixed $middleware): void
    {
        $handler = $this->createStub(RequestHandlerInterface::class);

        $this->expectException(InvalidMiddlewareException::class);

        $this->expectExceptionMessageIs(
            'Middleware at index 0 must implement MiddlewareInterface.',
        );

        // @phpstan-ignore argument.type (Intentionally invalid middleware.)
        new HttpPipeline($handler, [$middleware]);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidMiddlewareProvider(): iterable
    {
        yield 'null' => [null];
        yield 'string' => ['invalid'];
        yield 'integer' => [123];
        yield 'boolean' => [true];
        yield 'array' => [[]];
        yield 'invalid object' => [new stdClass()];
    }

    /**
     * @return iterable<string, array{list<int|string>}>
     */
    public static function invalidMiddlewareCollectionProvider(): iterable
    {
        yield 'associative keys' => [['custom']];
        yield 'non-zero starting index' => [[1, 2]];
        yield 'non-sequential indexes' => [[0, 2]];
        yield 'negative index' => [[-1, 0]];
        yield 'mixed keys' => [[0, 'custom']];
        yield 'unordered indexes' => [[1, 0]];
    }
}
