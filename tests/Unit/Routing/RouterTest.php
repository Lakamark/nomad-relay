<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use NomadRelay\Tests\Fixtures\Modules\TestRoutingModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

#[CoversClass(Router::class)]
final class RouterTest extends TestCase
{
    public function testCollectsApplicationRoutes(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.home',
                path: '/',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.dashboard',
                path: '/dashboard',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $router = new Router(
            modules: [],
            applicationRoutes: $definitions,
        );

        $this->assertSame($definitions, $router->routes());
    }

    public function testCollectsModuleRoutes(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'module.clock',
                path: '/api/clock',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'module.status',
                path: '/api/status',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $module = new TestRoutingModule($definitions);

        $router = new Router(
            modules: [$module],
        );

        $this->assertSame($definitions, $router->routes());
    }

    public function testReturnsAnEmptyRouteList(): void
    {
        $router = new Router(modules: []);

        $this->assertSame([], $router->routes());
    }

    public function testIgnoresModulesWithoutRouteProvider(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definition = new RouteDefinition(
            name: 'module.clock',
            path: '/api/clock',
            methods: ['GET'],
            handler: $handler,
        );

        $router = new Router(
            modules: [
                new TestModule(),
                new TestRoutingModule([$definition]),
                new TestModule(),
            ],
        );

        $this->assertSame([$definition], $router->routes());
    }

    public function testPreservesRouteCollectionOrder(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $applicationRoute = new RouteDefinition(
            name: 'app.home',
            path: '/',
            methods: ['GET'],
            handler: $handler,
        );

        $firstModuleRoute = new RouteDefinition(
            name: 'module.status',
            path: '/api/status',
            methods: ['GET'],
            handler: $handler,
        );

        $secondModuleRoute = new RouteDefinition(
            name: 'module.clock',
            path: '/api/clock',
            methods: ['GET'],
            handler: $handler,
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([$firstModuleRoute]),
                new TestRoutingModule([$secondModuleRoute]),
            ],
            applicationRoutes: [$applicationRoute],
        );

        $this->assertSame(
            [
                $applicationRoute,
                $firstModuleRoute,
                $secondModuleRoute,
            ],
            $router->routes(),
        );
    }

    public function testPreservesRoutesWithOverlappingGeneratorKeys(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $first = [
            new RouteDefinition('module.first.index', '/first', ['GET'], $handler),
            new RouteDefinition('module.first.show', '/first/{id}', ['GET'], $handler),
        ];

        $second = [
            new RouteDefinition('module.second.index', '/second', ['GET'], $handler),
            new RouteDefinition('module.second.show', '/second/{id}', ['GET'], $handler),
        ];

        $router = new Router(
            modules: [
                new TestRoutingModule($first),
                new TestRoutingModule($second),
            ],
        );

        $this->assertSame(
            [...$first, ...$second],
            $router->routes(),
        );
    }

    public function testRejectsDuplicateNamesAcrossApplicationAndModules(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $applicationRoute = new RouteDefinition(
            name: 'app.status',
            path: '/status',
            methods: ['GET'],
            handler: $handler,
        );

        $moduleRoute = new RouteDefinition(
            name: 'app.status',
            path: '/api/status',
            methods: ['GET'],
            handler: $handler,
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([$moduleRoute]),
            ],
            applicationRoutes: [$applicationRoute],
        );

        $this->expectException(DuplicateRouteNameException::class);
        $this->expectExceptionMessageIs(
            'Route name "app.status" is already registered.',
        );

        $router->routes();
    }

    public function testRejectsMethodConflictsAcrossApplicationAndModules(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $applicationRoute = new RouteDefinition(
            name: 'app.status',
            path: '/api/status',
            methods: ['GET'],
            handler: $handler,
        );

        $moduleRoute = new RouteDefinition(
            name: 'module.status',
            path: '/api/status',
            methods: ['GET'],
            handler: $handler,
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([$moduleRoute]),
            ],
            applicationRoutes: [$applicationRoute],
        );

        $this->expectException(ConflictingRouteException::class);
        $this->expectExceptionMessageIs(
            'Routes "app.status" and "module.status" '
            . 'accept a common HTTP method on "/api/status".',
        );

        $router->routes();
    }

    public function testHandlesMatchingApplicationRoute(): void
    {
        $request = Request::create('/dashboard');
        $response = new Response('Dashboard', Response::HTTP_OK);

        $receivedRequest = null;

        $handler = static function (Request $request) use (
            $response,
            &$receivedRequest,
        ): Response {
            $receivedRequest = $request;

            return $response;
        };

        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET'],
            handler: $handler,
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $result = $router->handle($request);

        $this->assertSame($response, $result);
        $this->assertSame($request, $receivedRequest);
    }

    public function testHandlesMatchingModuleRoute(): void
    {
        $request = Request::create('/api/status');

        $response = new Response(
            '{"status":"ok"}',
            Response::HTTP_OK,
            ['Content-Type' => 'application/json'],
        );

        $definition = new RouteDefinition(
            name: 'module.status',
            path: '/api/status',
            methods: ['GET'],
            handler: static fn (Request $request): Response => $response,
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([$definition]),
            ],
        );

        $result = $router->handle($request);

        $this->assertSame($response, $result);
    }

    public function testPassesDynamicRouteParametersToHandler(): void
    {
        $definition = new RouteDefinition(
            name: 'app.users.show',
            path: '/api/users/{id}',
            methods: ['GET'],
            handler: static function (Request $request): Response {
                return new Response(
                    $request->attributes->getString('id'),
                );
            },
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $request = Request::create('/api/users/42');

        $response = $router->handle($request);

        $this->assertSame('42', $response->getContent());
        $this->assertSame('42', $request->attributes->get('id'));
    }

    public function testPreservesRouteMatchingPriority(): void
    {
        $staticRoute = new RouteDefinition(
            name: 'app.users.create',
            path: '/api/users/create',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response('create'),
        );

        $dynamicRoute = new RouteDefinition(
            name: 'app.users.show',
            path: '/api/users/{id}',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response('show'),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [
                $staticRoute,
                $dynamicRoute,
            ],
        );

        $response = $router->handle(
            Request::create('/api/users/create'),
        );

        $this->assertSame('create', $response->getContent());
    }

    public function testReturnsNotFoundResponseForUnknownRoute(): void
    {
        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response('Dashboard'),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $response = $router->handle(
            Request::create('/unknown'),
        );

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        $this->assertJsonStringEqualsJsonString(
            '{"error":"Not found"}',
            (string) $response->getContent(),
        );
    }

    public function testReturnsMethodNotAllowedResponse(): void
    {
        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET', 'POST'],
            handler: static fn (Request $request): Response =>
            new Response('Dashboard'),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $response = $router->handle(
            Request::create('/dashboard', 'DELETE'),
        );

        $this->assertInstanceOf(JsonResponse::class, $response);

        $this->assertSame(
            Response::HTTP_METHOD_NOT_ALLOWED,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'GET, POST, HEAD',
            $response->headers->get('Allow'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Method not allowed"}',
            (string) $response->getContent(),
        );
    }

    public function testHandlesHeadRequestUsingGetRoute(): void
    {
        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET'],
            handler: static function (Request $request): Response {
                return new Response(
                    $request->getMethod(),
                    Response::HTTP_OK,
                );
            },
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $response = $router->handle(
            Request::create('/dashboard', 'HEAD'),
        );

        $this->assertSame(
            Response::HTTP_OK,
            $response->getStatusCode(),
        );

        $this->assertSame('HEAD', $response->getContent());
    }

    public function testIncludesImplicitHeadInAllowedMethods(): void
    {
        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response('Dashboard'),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $response = $router->handle(
            Request::create('/dashboard', 'DELETE'),
        );

        $this->assertSame(
            Response::HTTP_METHOD_NOT_ALLOWED,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'GET, HEAD',
            $response->headers->get('Allow'),
        );
    }

    public function testDoesNotIncludeHeadForPostOnlyRoute(): void
    {
        $definition = new RouteDefinition(
            name: 'app.users.store',
            path: '/api/users',
            methods: ['POST'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $response = $router->handle(
            Request::create('/api/users', 'HEAD'),
        );

        $this->assertSame(
            Response::HTTP_METHOD_NOT_ALLOWED,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'POST',
            $response->headers->get('Allow'),
        );
    }

    public function testDoesNotDuplicateExplicitHeadInAllowedMethods(): void
    {
        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET', 'HEAD'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $response = $router->handle(
            Request::create('/dashboard', 'DELETE'),
        );

        $this->assertSame(
            Response::HTTP_METHOD_NOT_ALLOWED,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'GET, HEAD',
            $response->headers->get('Allow'),
        );
    }

    public function testReturnsNotFoundResponseWhenNoRoutesAreRegistered(): void
    {
        $router = new Router(modules: []);

        $response = $router->handle(
            Request::create('/'),
        );

        $this->assertInstanceOf(JsonResponse::class, $response);

        $this->assertSame(
            Response::HTTP_NOT_FOUND,
            $response->getStatusCode(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Not found"}',
            (string) $response->getContent(),
        );
    }

    public function testPropagatesExceptionsThrownByRouteHandler(): void
    {
        $exception = new ResourceNotFoundException('Handler failure.');

        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET'],
            handler: static function (Request $request) use ($exception): Response {
                throw $exception;
            },
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $this->expectExceptionObject($exception);

        $router->handle(
            Request::create('/dashboard'),
        );
    }

    public function testPreservesExistingRequestAttributes(): void
    {
        $definition = new RouteDefinition(
            name: 'app.users.show',
            path: '/api/users/{id}',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $request = Request::create('/api/users/42');
        $request->attributes->set('requestId', 'request-123');

        $router->handle($request);

        $this->assertSame(
            'request-123',
            $request->attributes->get('requestId'),
        );

        $this->assertSame('42', $request->attributes->get('id'));

        $this->assertSame(
            'app.users.show',
            $request->attributes->get('_route'),
        );

        $this->assertFalse(
            $request->attributes->has('_controller'),
        );
    }
}
