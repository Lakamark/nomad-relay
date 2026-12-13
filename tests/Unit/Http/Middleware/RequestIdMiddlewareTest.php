<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http\Middleware;

use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Random\RandomException;
use RuntimeException;

#[CoversClass(RequestIdMiddleware::class)]
final class RequestIdMiddlewareTest extends TestCase
{
    /**
     * @throws RandomException
     */
    public function testAssignsRequestIdentifier(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($this->callback(
                static function (ServerRequestInterface $request): bool {
                    $requestId = $request->getAttribute('request_id');

                    return is_string($requestId)
                        && preg_match('/\A[a-f0-9]{32}\z/', $requestId) === 1;
                },
            ))
            ->willReturn($response);

        $middleware = new RequestIdMiddleware();

        $middleware->process($request, $handler);
    }

    /**
     * @throws RandomException
     */
    public function testAddsRequestIdentifierToResponse(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($response);

        $middleware = new RequestIdMiddleware();

        $result = $middleware->process($request, $handler);

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $result->getHeaderLine('X-Request-Id'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testSharesSameIdentifierBetweenRequestAndResponse(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $requestId = null;

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturnCallback(
                static function (ServerRequestInterface $request) use (
                    &$requestId,
                    $response,
                ): ResponseInterface {
                    $requestId = $request->getAttribute(
                        RequestIdMiddleware::ATTRIBUTE,
                    );

                    return $response;
                },
            );

        $middleware = new RequestIdMiddleware();

        $result = $middleware->process($request, $handler);

        $this->assertIsString($requestId);

        $this->assertSame(
            $requestId,
            $result->getHeaderLine(RequestIdMiddleware::HEADER),
        );
    }

    /**
     * @throws RandomException
     */
    public function testPreservesOriginalRequestAndResponse(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($response);

        $middleware = new RequestIdMiddleware();

        $result = $middleware->process($request, $handler);

        $this->assertNull(
            $request->getAttribute(RequestIdMiddleware::ATTRIBUTE),
        );

        $this->assertFalse(
            $response->hasHeader(RequestIdMiddleware::HEADER),
        );

        $this->assertNotSame($response, $result);

        $this->assertTrue(
            $result->hasHeader(RequestIdMiddleware::HEADER),
        );
    }

    /**
     * @throws RandomException
     */
    public function testGeneratesDistinctIdentifiersForEachRequest(): void
    {
        $factory = new Psr17Factory();

        $firstRequest = $factory->createServerRequest('GET', '/');
        $secondRequest = $factory->createServerRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($factory->createResponse(200));

        $middleware = new RequestIdMiddleware();

        $firstResponse = $middleware->process($firstRequest, $handler);
        $secondResponse = $middleware->process($secondRequest, $handler);

        $firstId = $firstResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $secondId = $secondResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $firstId,
        );

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $secondId,
        );

        $this->assertNotSame($firstId, $secondId);
    }

    /**
     * @throws RandomException
     */
    public function testIgnoresClientProvidedRequestIdentifier(): void
    {
        $factory = new Psr17Factory();

        $clientId = str_repeat('a', 32);

        $request = $factory
            ->createServerRequest('GET', '/')
            ->withHeader(RequestIdMiddleware::HEADER, $clientId);

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($factory->createResponse(200));

        $middleware = new RequestIdMiddleware();

        $response = $middleware->process($request, $handler);

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $requestId,
        );

        $this->assertNotSame($clientId, $requestId);
    }

    public function testIncludesRequestIdentifierInLoggingContext(): void
    {
        $factory = new Psr17Factory();

        $requestId = str_repeat('a', 32);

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
                    'request_id' => $requestId,
                ]),
            );

        $middleware = new ErrorMiddleware($factory, $logger);

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());
    }
}
