<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Http;

use NomadRelay\Http\RouterRequestHandler;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(RouterRequestHandler::class)]
final class RouterRequestHandlerTest extends TestBase
{
    use HttpAssertionTrait;

    public function testHandlesValidRequest(): void
    {
        $module = new AttributedHttpModule('Hello PSR-15');

        $handler = $this->createHandler(new Router([$module]));

        $request = $this->tools->createRequest(
            'GET',
            '/api/status',
        );

        $response = $handler->handle($request);

        $this->assertHttpResponse(
            $response,
            200,
            'Hello PSR-15',
        );
    }

    public function testPreservesResponseHeaders(): void
    {
        $route = new RouteDefinition(
            name: 'test.headers',
            path: '/api/headers',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(
                'OK',
                Response::HTTP_OK,
                [
                    'Content-Type' => 'text/plain',
                    'X-NomadRelay' => 'test',
                    'Cache-Control' => 'no-store',
                ],
            ),
        );

        $handler = $this->createHandler(new Router([], [$route]));

        $request = $this->tools->createRequest(
            'GET',
            '/api/headers',
        );

        $response = $handler->handle($request);

        $this->assertSame(
            'text/plain',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertSame(
            'test',
            $response->getHeaderLine('X-NomadRelay'),
        );

        $this->assertStringContainsString(
            'no-store',
            $response->getHeaderLine('Cache-Control'),
        );
    }

    public function testPreservesRequestHeaders(): void
    {
        $route = new RouteDefinition(
            name: 'test.request-headers',
            path: '/api/headers',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(
                $request->headers->get('X-Request-ID', ''),
            ),
        );

        $handler = $this->createHandler(new Router([], [$route]));

        $request = $this->tools->createRequest(
            'GET',
            '/api/headers',
        )->withHeader('X-Request-ID', 'nomad-test-123');

        $response = $handler->handle($request);

        $this->assertSame(
            'nomad-test-123',
            (string) $response->getBody(),
        );
    }

    public function testPreservesQueryParameters(): void
    {
        $route = new RouteDefinition(
            name: 'test.query',
            path: '/api/search',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(
                sprintf(
                    '%s:%d',
                    $request->query->getString('search'),
                    $request->query->getInt('page'),
                ),
            ),
        );

        $handler = $this->createHandler(new Router([], [$route]));

        $request = $this->tools->createRequest(
            'GET',
            '/api/search?search=nomad&page=2',
        )->withQueryParams([
            'search' => 'nomad',
            'page' => '2',
        ]);

        $response = $handler->handle($request);

        $this->assertSame(
            'nomad:2',
            (string) $response->getBody(),
        );
    }

    public function testPreservesRequestBody(): void
    {
        $payload = '{"name":"Nomad","language":"fr"}';

        $route = new RouteDefinition(
            name: 'test.request-body',
            path: '/api/resources',
            methods: ['POST'],
            handler: static fn (Request $request): Response =>
            new Response($request->getContent()),
        );

        $handler = $this->createHandler(new Router([], [$route]));

        $request = $this->tools->createRequest(
            'POST',
            '/api/resources',
        )
            ->withHeader('Content-Type', 'application/json')
            ->withBody(
                $this->tools->httpFactory()->createStream($payload),
            );

        $response = $handler->handle($request);

        $this->assertSame(
            $payload,
            (string) $response->getBody(),
        );
    }

    public function testPreservesNotFoundResponse(): void
    {
        $handler = $this->createHandler(new Router([]));

        $request = $this->tools->createRequest(
            'GET',
            '/api/unknown',
        );

        $response = $handler->handle($request);

        $this->assertSame(
            Response::HTTP_NOT_FOUND,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Not found"}',
            (string) $response->getBody(),
        );
    }

    public function testPreservesMethodNotAllowedResponse(): void
    {
        $module = new AttributedHttpModule();

        $handler = $this->createHandler(new Router([$module]));

        $request = $this->tools->createRequest(
            'POST',
            '/api/status',
        );

        $response = $handler->handle($request);

        $this->assertSame(
            Response::HTTP_METHOD_NOT_ALLOWED,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertEqualsCanonicalizing(
            ['GET', 'HEAD'],
            array_map(
                'trim',
                explode(',', $response->getHeaderLine('Allow')),
            ),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Method not allowed"}',
            (string) $response->getBody(),
        );
    }

    public function testPropagatesHandlerException(): void
    {
        $route = $this->tools->createFailingRoute(
            name: 'test.failure',
            path: '/api/failure',
            cause: new RuntimeException('Unexpected handler failure.'),
        );

        $handler = $this->createHandler(new Router([], [$route]));

        $request = $this->tools->createRequest(
            'GET',
            '/api/failure',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Unexpected handler failure.');

        $handler->handle($request);
    }

    #[DataProvider('responseStatusCodeProvider')]
    public function testPreservesResponseStatusCode(int $statusCode): void
    {
        $route = $this->tools->createStaticRoute(
            name: 'test.create',
            path: '/api/resources',
            body: '',
            methods: ['POST'],
            statusCode: $statusCode,
        );

        $handler = $this->createHandler(new Router([], [$route]));

        $request = $this->tools->createRequest(
            'POST',
            '/api/resources',
        );

        $response = $handler->handle($request);

        $this->assertSame($statusCode, $response->getStatusCode());
    }

    /**
     * Provides representative HTTP response status codes.
     *
     * @return iterable<string, array{int}>
     */
    public static function responseStatusCodeProvider(): iterable
    {
        yield 'created' => [Response::HTTP_CREATED];
        yield 'accepted' => [Response::HTTP_ACCEPTED];
        yield 'no content' => [Response::HTTP_NO_CONTENT];
        yield 'bad request' => [Response::HTTP_BAD_REQUEST];
        yield 'forbidden' => [Response::HTTP_FORBIDDEN];
        yield 'conflict' => [Response::HTTP_CONFLICT];
        yield 'internal server error' => [
            Response::HTTP_INTERNAL_SERVER_ERROR,
        ];
    }

    /**
     * Creates a request handler using the actual HTTP message converters.
     *
     * Uses the PSR-17 factory provided by the test tools to construct
     * the PSR-7 messages required by the Symfony HTTP bridge.
     *
     * @param Router $router Router responsible for request dispatching.
     *
     * @return RouterRequestHandler The configured request handler.
     */
    private function createHandler(Router $router): RouterRequestHandler
    {
        $factory = $this->tools->httpFactory();

        return new RouterRequestHandler(
            $router,
            new HttpFoundationFactory(),
            new PsrHttpFactory(
                $factory,
                $factory,
                $factory,
                $factory,
            ),
        );
    }
}
