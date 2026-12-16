<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http\Middleware;

use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;
use Throwable;
use TypeError;

#[CoversClass(ErrorMiddleware::class)]
final class ErrorMiddlewareTest extends TestBase
{
    use HttpAssertionTrait;

    /**
     * @throws Throwable
     */
    public function testPreservesSuccessfulResponse(): void
    {
        $request = $this->tools->createRequest('GET', '/');

        $response = $this->tools->createResponse()
            ->withBody(
                $this->tools->httpFactory()->createStream('OK'),
            );

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($response);

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
        );

        $this->assertSame(
            $response,
            $middleware->process($request, $handler),
        );
    }

    /**
     * @throws Throwable
     */
    public function testDoesNotExposeInternalErrorDetails(): void
    {
        $request = $this->tools->createRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException(
                new RuntimeException(
                    'Database connection failed: sensitive credentials.',
                ),
            );

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
        );

        $response = $middleware->process($request, $handler);

        $this->assertHttpResponse(
            $response,
            500,
            '{"error":"Internal server error"}',
        );
    }

    /**
     * @throws Throwable
     */
    public function testReturnsErrorResponseWhenLoggerFails(): void
    {
        $request = $this->tools->createRequest('GET', '/');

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

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
            $logger,
        );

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

    /**
     * @throws Throwable
     */
    public function testReturnsErrorResponseWhenRequestAttributeAccessFails(): void
    {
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

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
            $logger,
        );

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

    /**
     * @throws Throwable
     */
    #[DataProvider('throwableProvider')]
    public function testReturnsInternalServerErrorWhenHandlerThrows(
        Throwable $cause,
    ): void {
        $request = $this->tools->createRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException($cause);

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
        );

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('throwableProvider')]
    public function testReturnsJsonErrorResponse(Throwable $cause): void
    {
        $request = $this->tools->createRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException($cause);

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
        );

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

    /**
     * @throws Throwable
     */
    #[DataProvider('throwableProvider')]
    public function testReportsOriginalFailure(Throwable $cause): void
    {
        $request = $this->tools->createRequest('GET', '/');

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

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
            $logger,
        );

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('invalidRequestIdentifierProvider')]
    public function testIgnoresInvalidRequestIdentifier(mixed $requestId): void
    {
        $request = $this->tools
            ->createRequest('GET', '/')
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

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
            $logger,
        );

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
     * Provides request identifiers that must be excluded
     * from the error logging context.
     *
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
