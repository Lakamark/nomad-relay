<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http\Middleware;

use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ApplicationAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Random\RandomException;
use RuntimeException;
use Throwable;

#[CoversClass(RequestIdMiddleware::class)]
final class RequestIdMiddlewareTest extends TestBase
{
    use ApplicationAssertionTrait;

    /**
     * @throws RandomException
     */
    public function testAssignsRequestIdentifier(): void
    {
        $request = $this->tools->createRequest('GET', '/');
        $response = $this->tools->createResponse();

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
        $request = $this->tools->createRequest('GET', '/');
        $response = $this->tools->createResponse();

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($response);

        $middleware = new RequestIdMiddleware();

        $result = $middleware->process($request, $handler);

        $this->assertValidRequestId(
            $result->getHeaderLine('X-Request-Id'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testSharesSameIdentifierBetweenRequestAndResponse(): void
    {
        $request = $this->tools->createRequest('GET', '/');
        $response = $this->tools->createResponse(200);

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
        $request = $this->tools->createRequest('GET', '/');
        $response = $this->tools->createResponse(200);

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($response);

        $middleware = new RequestIdMiddleware();

        $result = $middleware->process($request, $handler);

        $this->assertNull(
            $request->getAttribute(RequestIdMiddleware::ATTRIBUTE),
        );

        $this->assertResponseHasNoRequestId($response);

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
        $firstRequest = $this->tools->createRequest('GET', '/');
        $secondRequest = $this->tools->createRequest('GET', '/');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($this->tools->createResponse());

        $middleware = new RequestIdMiddleware();

        $firstResponse = $middleware->process($firstRequest, $handler);
        $secondResponse = $middleware->process($secondRequest, $handler);

        $firstId = $firstResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $secondId = $secondResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertValidRequestId($firstId);
        $this->assertValidRequestId($secondId);

        $this->assertNotSame($firstId, $secondId);
    }

    /**
     * @throws RandomException
     */
    public function testIgnoresClientProvidedRequestIdentifier(): void
    {
        $clientId = str_repeat('a', 32);

        $request = $this->tools
            ->createRequest('GET', '/')
            ->withHeader(RequestIdMiddleware::HEADER, $clientId);

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willReturn($this->tools->createResponse());

        $middleware = new RequestIdMiddleware();

        $response = $middleware->process($request, $handler);

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertValidRequestId($requestId);

        $this->assertNotSame($clientId, $requestId);
    }

    /**
     * @throws Throwable
     */
    public function testIncludesRequestIdentifierInLoggingContext(): void
    {
        $requestId = str_repeat('a', 32);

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
                    'request_id' => $requestId,
                ]),
            );

        $middleware = new ErrorMiddleware(
            $this->tools->httpFactory(),
            $logger,
        );

        $response = $middleware->process($request, $handler);

        $this->assertSame(500, $response->getStatusCode());
    }
}
