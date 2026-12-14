<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Http;

use NomadRelay\Http\HttpPipeline;
use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\KernelBootMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Http\RouterRequestHandler;
use NomadRelay\Kernel;
use NomadRelay\Modules\ModuleLoader;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use Stringable;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

#[CoversNothing]
final class HttpPipelineIntegrationTest extends TestCase
{
    public function testProcessesRequestThroughCompletePipeline(): void
    {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $router = new Router([$module]);

        $factory = new Psr17Factory();

        $pipeline = $this->createPipeline(
            $kernel,
            $router,
            $factory,
        );

        $request = $factory->createServerRequest(
            'GET',
            '/api/status',
        );

        $this->assertFalse($kernel->isBooted());

        $response = $pipeline->handle($request);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertSame(
            'OK',
            (string) $response->getBody(),
        );

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $response->getHeaderLine(RequestIdMiddleware::HEADER),
        );
    }

    public function testHandlesUnexpectedRouteFailure(): void
    {
        $cause = new RuntimeException('Unexpected route failure.');

        $kernel = new Kernel(new ModuleLoader([]));

        $router = new Router([], [
            new RouteDefinition(
                'test.failure',
                '/api/failure',
                ['GET'],
                static function () use ($cause): never {
                    throw $cause;
                },
            ),
        ]);

        $factory = new Psr17Factory();

        $loggedContext = [];

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->willReturnCallback(
                static function (
                    string|Stringable $message,
                    array $context,
                ) use (&$loggedContext): void {
                    $loggedContext = $context;
                },
            );

        $pipeline = $this->createPipeline(
            $kernel,
            $router,
            $factory,
            $logger,
        );

        $request = $factory->createServerRequest(
            'GET',
            '/api/failure',
        );

        $response = $pipeline->handle($request);

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertTrue($kernel->isBooted());

        $this->assertSame(500, $response->getStatusCode());

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertSame(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $requestId,
        );

        $this->assertSame([
            'exception' => $cause,
            'request_id' => $requestId,
        ], $loggedContext);
    }

    #[DataProvider('routingErrorProvider')]
    public function testPreservesRoutingErrorResponses(
        string $method,
        string $path,
        int $expectedStatus,
        string $expectedBody,
    ): void {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $router = new Router([$module]);

        $factory = new Psr17Factory();

        $pipeline = $this->createPipeline(
            $kernel,
            $router,
            $factory,
        );

        $request = $factory->createServerRequest($method, $path);

        $response = $pipeline->handle($request);

        $this->assertTrue($kernel->isBooted());

        $this->assertSame(
            $expectedStatus,
            $response->getStatusCode(),
        );

        $this->assertSame(
            $expectedBody,
            (string) $response->getBody(),
        );

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $response->getHeaderLine(RequestIdMiddleware::HEADER),
        );
    }

    /**
     * @return iterable<string, array{string, string, int, string}>
     */
    public static function routingErrorProvider(): iterable
    {
        yield 'route not found' => [
            'GET',
            '/unknown',
            404,
            '{"error":"Not found"}',
        ];

        yield 'method not allowed' => [
            'POST',
            '/api/status',
            405,
            '{"error":"Method not allowed"}',
        ];
    }

    public function testConvertsMultipleDelegationsIntoErrorResponse(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $response = $factory->createResponse(200);

        $terminal = $this->createMock(RequestHandlerInterface::class);

        $terminal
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

        $pipeline = new HttpPipeline(
            $terminal,
            [
                new ErrorMiddleware($factory),
                $middleware,
            ],
        );

        $result = $pipeline->handle($request);

        $this->assertSame(500, $result->getStatusCode());

        $this->assertSame(
            'application/json',
            $result->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Internal server error"}',
            (string) $result->getBody(),
        );
    }

    public function testHandlesRequestIdentifierAttributeFailure(): void
    {
        $factory = new Psr17Factory();

        $cause = new RuntimeException(
            'Unable to assign request identifier.',
        );

        $request = $this->createMock(ServerRequestInterface::class);

        $request
            ->expects($this->once())
            ->method('withAttribute')
            ->with(
                RequestIdMiddleware::ATTRIBUTE,
                $this->matchesRegularExpression('/\A[a-f0-9]{32}\z/'),
            )
            ->willThrowException($cause);

        $request
            ->method('getAttribute')
            ->willReturn(null);

        $terminal = $this->createMock(RequestHandlerInterface::class);

        $terminal
            ->expects($this->never())
            ->method('handle');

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

        $pipeline = new HttpPipeline(
            $terminal,
            [
                new ErrorMiddleware($factory, $logger),
                new RequestIdMiddleware(),
                new ErrorMiddleware($factory, $logger),
            ],
        );

        $response = $pipeline->handle($request);

        $this->assertSame(500, $response->getStatusCode());

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );

        $this->assertFalse(
            $response->hasHeader(RequestIdMiddleware::HEADER),
        );
    }

    public function testHandlesRequestIdentifierHeaderFailure(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $cause = new RuntimeException(
            'Unable to assign response identifier.',
        );

        $response = $this->createMock(ResponseInterface::class);

        $response
            ->expects($this->once())
            ->method('withHeader')
            ->with(
                RequestIdMiddleware::HEADER,
                $this->matchesRegularExpression('/\A[a-f0-9]{32}\z/'),
            )
            ->willThrowException($cause);

        $terminal = $this->createMock(RequestHandlerInterface::class);

        $terminal
            ->expects($this->once())
            ->method('handle')
            ->willReturn($response);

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

        $pipeline = new HttpPipeline(
            $terminal,
            [
                new ErrorMiddleware($factory, $logger),
                new RequestIdMiddleware(),
                new ErrorMiddleware($factory, $logger),
            ],
        );

        $result = $pipeline->handle($request);

        $this->assertSame(500, $result->getStatusCode());

        $this->assertSame(
            'application/json',
            $result->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Internal server error"}',
            (string) $result->getBody(),
        );

        $this->assertFalse(
            $result->hasHeader(RequestIdMiddleware::HEADER),
        );
    }

    public function testHandlesInnerErrorResponseFactoryFailure(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $originalCause = new RuntimeException(
            'Unexpected terminal failure.',
        );

        $secondaryCause = new RuntimeException(
            'Unable to create inner error response.',
        );

        $terminal = $this->createMock(RequestHandlerInterface::class);

        $terminal
            ->expects($this->once())
            ->method('handle')
            ->willThrowException($originalCause);

        $attempts = 0;

        $responseFactory = $this->createMock(
            ResponseFactoryInterface::class,
        );

        $responseFactory
            ->expects($this->exactly(2))
            ->method('createResponse')
            ->with(500)
            ->willReturnCallback(
                static function () use (
                    $factory,
                    $secondaryCause,
                    &$attempts,
                ): ResponseInterface {
                    $attempts++;

                    if ($attempts === 1) {
                        throw $secondaryCause;
                    }

                    return $factory->createResponse(500);
                },
            );

        $pipeline = new HttpPipeline(
            $terminal,
            [
                new ErrorMiddleware($responseFactory),
                new RequestIdMiddleware(),
                new ErrorMiddleware($responseFactory),
            ],
        );

        $response = $pipeline->handle($request);

        $this->assertSame(500, $response->getStatusCode());

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );

        $this->assertFalse(
            $response->hasHeader(RequestIdMiddleware::HEADER),
        );
    }

    public function testPropagatesPersistentErrorResponseFactoryFailure(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $originalCause = new RuntimeException(
            'Unexpected terminal failure.',
        );

        $factoryCause = new RuntimeException(
            'Unable to create error response.',
        );

        $terminal = $this->createMock(RequestHandlerInterface::class);

        $terminal
            ->expects($this->once())
            ->method('handle')
            ->willThrowException($originalCause);

        $responseFactory = $this->createMock(
            ResponseFactoryInterface::class,
        );

        $responseFactory
            ->expects($this->exactly(2))
            ->method('createResponse')
            ->with(500)
            ->willThrowException($factoryCause);

        $pipeline = new HttpPipeline(
            $terminal,
            [
                new ErrorMiddleware($responseFactory),
                new RequestIdMiddleware(),
                new ErrorMiddleware($responseFactory),
            ],
        );

        $this->expectExceptionObject($factoryCause);

        $pipeline->handle($request);
    }

    /**
     * Creates a complete HTTP pipeline for integration testing.
     *
     * The pipeline uses the provided kernel and router together
     * with the standard HTTP middleware execution order.
     *
     * The same PSR-17 factory is shared by the HTTP message bridge
     * and the error middleware.
     *
     * A null logger is used by default unless a custom logger
     * is provided for error correlation assertions.
     *
     * @param Kernel $kernel Application kernel.
     * @param Router $router Router responsible for request dispatching.
     * @param Psr17Factory $factory Shared HTTP message factory.
     * @param LoggerInterface $logger Logger used for error reporting.
     *
     * @return HttpPipeline Fully assembled HTTP pipeline.
     */
    private function createPipeline(
        Kernel $kernel,
        Router $router,
        Psr17Factory $factory,
        LoggerInterface $logger = new NullLogger(),
    ): HttpPipeline {
        $handler = new RouterRequestHandler(
            $router,
            new HttpFoundationFactory(),
            new PsrHttpFactory(
                $factory,
                $factory,
                $factory,
                $factory,
            ),
        );

        return new HttpPipeline(
            $handler,
            [
                new ErrorMiddleware($factory, $logger),
                new RequestIdMiddleware(),
                new ErrorMiddleware($factory, $logger),
                new KernelBootMiddleware($kernel),
            ],
        );
    }
}
