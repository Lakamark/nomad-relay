<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http\Middleware;

use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;
use Throwable;
use TypeError;

#[CoversClass(ErrorMiddleware::class)]
final class ErrorMiddlewareTest extends TestCase
{
    public function testPreservesSuccessfulResponse(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $response = $factory->createResponse(200)
            ->withBody($factory->createStream('OK'));

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($response);

        $middleware = new ErrorMiddleware($factory);

        $this->assertSame(
            $response,
            $middleware->process($request, $handler),
        );
    }

    public function testDoesNotExposeInternalErrorDetails(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException(
                new RuntimeException(
                    'Database connection failed: sensitive credentials.',
                ),
            );

        $middleware = new ErrorMiddleware($factory);

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());

        $this->assertSame(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );
    }

    public function testReturnsErrorResponseWhenLoggerFails(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException(
                new RuntimeException('Unexpected handler failure.'),
            );

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->willThrowException(
                new RuntimeException('Unable to write log entry.'),
            );

        $middleware = new ErrorMiddleware($factory, $logger);

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );
    }

    public function testReturnsErrorResponseWhenRequestAttributeAccessFails(): void
    {
        $factory = new Psr17Factory();

        $cause = new RuntimeException(
            'Unexpected handler failure.',
        );

        $request = $this->createMock(ServerRequestInterface::class);

        $request
            ->expects($this->once())
            ->method('getAttribute')
            ->with(RequestIdMiddleware::ATTRIBUTE)
            ->willThrowException(
                new RuntimeException('Unable to read request attribute.'),
            );

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willThrowException($cause);

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->with(
                'Unexpected failure while handling an HTTP request.',
                $this->identicalTo([
                    'exception' => $cause,
                ]),
            );

        $middleware = new ErrorMiddleware($factory, $logger);

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );
    }

    #[DataProvider('throwableProvider')]
    public function testReturnsInternalServerErrorWhenHandlerThrows(
        Throwable $cause,
    ): void {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException($cause);

        $middleware = new ErrorMiddleware($factory);

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());
    }

    #[DataProvider('throwableProvider')]
    public function testReturnsJsonErrorResponse(Throwable $cause): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException($cause);

        $middleware = new ErrorMiddleware($factory);

        $response = $middleware->process($request, $handler);

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );
    }

    #[DataProvider('throwableProvider')]
    public function testReportsOriginalFailure(Throwable $cause): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException($cause);

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->with(
                'Unexpected failure while handling an HTTP request.',
                $this->identicalTo(['exception' => $cause]),
            );

        $middleware = new ErrorMiddleware($factory, $logger);

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());
    }

    #[DataProvider('invalidRequestIdentifierProvider')]
    public function testIgnoresInvalidRequestIdentifier(mixed $requestId): void
    {
        $factory = new Psr17Factory();

        $request = $factory
            ->createServerRequest('GET', '/')
            ->withAttribute(
                RequestIdMiddleware::ATTRIBUTE,
                $requestId,
            );

        $cause = new RuntimeException('Unexpected handler failure.');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException($cause);

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->with(
                'Unexpected failure while handling an HTTP request.',
                $this->identicalTo([
                    'exception' => $cause,
                ]),
            );

        $middleware = new ErrorMiddleware($factory, $logger);

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());
    }

    /**
     * Provides representative exceptions and PHP errors
     * that may occur during request processing.
     *
     * @return iterable<string, array{Throwable}>
     */
    public static function throwableProvider(): iterable
    {
        yield 'runtime exception' => [
            new RuntimeException('Unexpected handler failure.'),
        ];

        yield 'type error' => [
            new TypeError('Unexpected type error.'),
        ];
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidRequestIdentifierProvider(): iterable
    {
        yield 'null' => [null];
        yield 'empty string' => [''];
        yield 'integer' => [123];
        yield 'boolean' => [true];
        yield 'array' => [['invalid']];
        yield 'object' => [new stdClass()];
    }
}
