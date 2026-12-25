<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use LogicException;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RouteRegistrationsProviderInterface;
use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Routing\RouteOriginType;
use NomadRelay\Routing\Router;
use NomadRelay\Routing\RouteRegistration;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use NomadRelay\Tests\Fixtures\Modules\TestRouteRegistrationsModule;
use NomadRelay\Tests\Fixtures\Modules\TestRoutingModule;
use NomadRelay\Tests\Fixtures\Modules\Weather\Controller\ForecastController;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

#[CoversClass(Router::class)]
final class RouterTest extends TestBase
{
    public function testCollectsApplicationRoutes(): void
    {
        $definitions = [
            $this->tools->createStaticRoute(
                name: 'app.home',
                path: '/',
                body: '',
            ),
            $this->tools->createStaticRoute(
                name: 'app.dashboard',
                path: '/dashboard',
                body: '',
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
        $definitions = [
            $this->tools->createStaticRoute(
                name: 'module.clock',
                path: '/api/clock',
                body: '',
            ),
            $this->tools->createStaticRoute(
                name: 'module.status',
                path: '/api/status',
                body: '',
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
        $definition = $this->tools->createStaticRoute(
            name: 'module.clock',
            path: '/api/clock',
            body: '',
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
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'app.home',
            path: '/',
            body: '',
        );

        $firstModuleRoute = $this->tools->createStaticRoute(
            name: 'module.status',
            path: '/api/status',
            body: '',
        );

        $secondModuleRoute = $this->tools->createStaticRoute(
            name: 'module.clock',
            path: '/api/clock',
            body: '',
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
        $first = [
            $this->tools->createStaticRoute('module.first.index', '/first', ''),
            $this->tools->createStaticRoute('module.first.show', '/first/{id}', ''),
        ];

        $second = [
            $this->tools->createStaticRoute('module.second.index', '/second', ''),
            $this->tools->createStaticRoute('module.second.show', '/second/{id}', ''),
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
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'app.status',
            path: '/status',
            body: '',
        );

        $moduleRoute = $this->tools->createStaticRoute(
            name: 'app.status',
            path: '/api/status',
            body: '',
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
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'app.status',
            path: '/api/status',
            body: '',
        );

        $moduleRoute = $this->tools->createStaticRoute(
            name: 'module.status',
            path: '/api/status',
            body: '',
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
        $staticRoute = $this->tools->createStaticRoute(
            name: 'app.users.create',
            path: '/api/users/create',
            body: 'create',
        );

        $dynamicRoute = $this->tools->createStaticRoute(
            name: 'app.users.show',
            path: '/api/users/{id}',
            body: 'show',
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
        $definition = $this->tools->createStaticRoute(
            name: 'app.dashboard',
            path: '/dashboard',
            body: 'Dashboard',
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
        $definition = $this->tools->createStaticRoute(
            name: 'app.dashboard',
            path: '/dashboard',
            body: 'Dashboard',
            methods: ['GET', 'POST'],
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
        $definition = $this->tools->createStaticRoute(
            name: 'app.dashboard',
            path: '/dashboard',
            body: 'Dashboard',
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
        $definition = $this->tools->createStaticRoute(
            name: 'app.users.store',
            path: '/api/users',
            body: '',
            methods: ['POST'],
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
        $definition = $this->tools->createStaticRoute(
            name: 'app.dashboard',
            path: '/dashboard',
            body: '',
            methods: ['GET', 'HEAD'],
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

        $definition = $this->tools->createFailingRoute(
            name: 'app.dashboard',
            path: '/dashboard',
            cause: $exception,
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
        $definition = $this->tools->createStaticRoute(
            name: 'app.users.show',
            path: '/api/users/{id}',
            body: '',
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

    public function testDuplicateRouteNamesTakePrecedenceOverMethodConflicts(): void
    {
        $definitions = [
            $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/api/weather',
                body: '',
            ),
            $this->tools->createStaticRoute(
                name: 'forecast.index',
                path: '/api/weather',
                body: '',
            ),
            $this->tools->createStaticRoute(
                name: 'weather.index',
                path: '/api/climate',
                body: '',
            ),
        ];

        $router = new Router(
            modules: [],
            applicationRoutes: $definitions,
        );

        $this->expectException(DuplicateRouteNameException::class);

        $this->expectExceptionMessageIs(
            'Route name "weather.index" is already registered.',
        );

        $router->routes();
    }

    /**
     * Verifies that route diagnostics report conflicts across
     * application and module routes without throwing validation exceptions.
     */
    public function testDiagnosesApplicationAndModuleRouteConflicts(): void
    {
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/weather',
            body: '',
        );

        $duplicateName = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/forecast',
            body: '',
        );

        $duplicatePath = $this->tools->createStaticRoute(
            name: 'climate.index',
            path: '/api/weather',
            body: '',
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([
                    $duplicateName,
                    $duplicatePath,
                ]),
            ],
            applicationRoutes: [$applicationRoute],
        );

        $conflicts = $router->diagnoseRoutes();

        $this->assertCount(2, $conflicts);

        $this->assertSame(
            RouteConflictType::DuplicateName,
            $conflicts[0]->type,
        );

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflicts[1]->type,
        );

        $this->assertSame($applicationRoute, $conflicts[0]->first);
        $this->assertSame($duplicateName, $conflicts[0]->second);

        $this->assertSame($applicationRoute, $conflicts[1]->first);
        $this->assertSame($duplicatePath, $conflicts[1]->second);

        foreach ($conflicts as $conflict) {
            $this->assertNotNull($conflict->firstOrigin);
            $this->assertNotNull($conflict->secondOrigin);

            $this->assertSame(
                RouteOriginType::Application,
                $conflict->firstOrigin->type,
            );

            $this->assertNull($conflict->firstOrigin->moduleClass);
            $this->assertNull($conflict->firstOrigin->controllerClass);
            $this->assertNull($conflict->firstOrigin->method);

            $this->assertSame(
                RouteOriginType::Module,
                $conflict->secondOrigin->type,
            );

            $this->assertSame(
                TestRoutingModule::class,
                $conflict->secondOrigin->moduleClass,
            );

            $this->assertNull($conflict->secondOrigin->controllerClass);
            $this->assertNull($conflict->secondOrigin->method);
        }
    }

    /**
     * Verifies that an empty router reports no conflicts.
     */
    public function testDiagnosesEmptyRouter(): void
    {
        $router = new Router(modules: []);

        $this->assertSame([], $router->diagnoseRoutes());
    }

    /**
     * Verifies that valid application and module routes
     * produce no diagnostic conflicts.
     */
    public function testDiagnosesValidRoutesWithoutConflicts(): void
    {
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'app.status',
            path: '/status',
            body: '',
        );

        $moduleRoute = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/weather',
            body: '',
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([$moduleRoute]),
            ],
            applicationRoutes: [$applicationRoute],
        );

        $this->assertSame([], $router->diagnoseRoutes());

        $this->assertSame(
            [$applicationRoute, $moduleRoute],
            $router->routes(),
        );
    }

    /**
     * Verifies that repeated diagnostics produce consistent
     * results without accumulating previous conflicts.
     */
    public function testRepeatedDiagnosticsProduceConsistentResults(): void
    {
        $first = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/weather',
            body: '',
        );

        $second = $this->tools->createStaticRoute(
            name: 'forecast.index',
            path: '/api/weather',
            body: '',
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$first, $second],
        );

        $initial = $router->diagnoseRoutes();
        $repeated = $router->diagnoseRoutes();

        $this->assertCount(1, $initial);
        $this->assertCount(1, $repeated);

        $this->assertSame($initial[0]->type, $repeated[0]->type);
        $this->assertSame($first, $repeated[0]->first);
        $this->assertSame($second, $repeated[0]->second);
    }

    /**
     * Verifies that inspecting conflicts does not disable
     * subsequent runtime route validation.
     */
    public function testDiagnosticsPreserveRuntimeValidation(): void
    {
        $first = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/weather',
            body: '',
        );

        $second = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/forecast',
            body: '',
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$first, $second],
        );

        $conflicts = $router->diagnoseRoutes();

        $this->assertCount(1, $conflicts);

        $this->assertSame(
            RouteConflictType::DuplicateName,
            $conflicts[0]->type,
        );

        $this->expectException(DuplicateRouteNameException::class);

        $router->routes();
    }

    /**
     * Verifies that a shared route definition preserves independent
     * registration origins across the application and a module.
     */
    public function testPreservesIndependentOriginsForSharedRouteDefinition(): void
    {
        $definition = $this->tools->createStaticRoute(
            name: 'weather.index',
            path: '/api/weather',
            body: '',
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([$definition]),
            ],
            applicationRoutes: [$definition],
        );

        $conflicts = $router->diagnoseRoutes();

        $this->assertCount(2, $conflicts);

        $this->assertSame(
            RouteConflictType::DuplicateName,
            $conflicts[0]->type,
        );

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflicts[1]->type,
        );

        foreach ($conflicts as $conflict) {
            $this->assertSame($definition, $conflict->first);
            $this->assertSame($definition, $conflict->second);

            $this->assertNotNull($conflict->firstOrigin);
            $this->assertNotNull($conflict->secondOrigin);

            $this->assertSame(
                RouteOriginType::Application,
                $conflict->firstOrigin->type,
            );

            $this->assertSame(
                RouteOriginType::Module,
                $conflict->secondOrigin->type,
            );

            $this->assertSame(
                TestRoutingModule::class,
                $conflict->secondOrigin->moduleClass,
            );

            $this->assertNotSame(
                $conflict->firstOrigin,
                $conflict->secondOrigin,
            );
        }
    }

    /**
     * Verifies that diagnostics preserve explicit registration
     * metadata supplied by a community module.
     */
    public function testPreservesCustomModuleRegistrationOrigins(): void
    {
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'application.weather',
            path: '/api/weather',
            body: '',
        );

        $moduleRoute = $this->tools->createStaticRoute(
            name: 'community.weather',
            path: '/api/weather',
            body: '',
        );

        $origin = RouteOrigin::controller(
            moduleClass: TestRouteRegistrationsModule::class,
            controllerClass: ForecastController::class,
            method: 'index',
        );

        $module = new TestRouteRegistrationsModule([
            new RouteRegistration(
                definition: $moduleRoute,
                origin: $origin,
            ),
        ]);

        $router = new Router(
            modules: [$module],
            applicationRoutes: [$applicationRoute],
        );

        $conflicts = $router->diagnoseRoutes();

        $this->assertCount(1, $conflicts);

        $conflict = $conflicts[0];

        $this->assertSame(
            RouteConflictType::MethodOverlap,
            $conflict->type,
        );

        $this->assertSame($applicationRoute, $conflict->first);
        $this->assertSame($moduleRoute, $conflict->second);
        $this->assertSame($origin, $conflict->secondOrigin);
    }

    /**
     * Verifies that normal routing never requests diagnostic
     * registration metadata from an enriched module.
     */
    public function testNormalRoutingDoesNotRequestModuleRegistrations(): void
    {
        $route = $this->tools->createStaticRoute(
            name: 'community.weather',
            path: '/api/weather',
            body: 'Weather',
        );

        $module = new class ($route) implements
            ModuleInterface,
            RouteRegistrationsProviderInterface
        {
            public function __construct(
                private readonly RouteDefinition $route,
            ) {
            }

            public function load(): void
            {
            }

            /** @return iterable<RouteDefinition> */
            public function routes(): iterable
            {
                yield $this->route;
            }

            /** @return iterable<RouteRegistration> */
            public function registrations(): iterable
            {
                throw new LogicException(
                    'Diagnostic metadata must not be requested during normal routing.',
                );
            }
        };

        $router = new Router(modules: [$module]);

        $this->assertSame([$route], $router->routes());

        $this->assertSame(
            '/api/weather',
            $router->generateUri('community.weather'),
        );

        $response = $router->handle(
            Request::create('/api/weather', 'GET'),
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    /**
     * Verifies that normal routing does not request diagnostic
     * registrations from an additional route provider.
     */
    public function testNormalRoutingDoesNotRequestProviderRegistrations(): void
    {
        $route = $this->tools->createStaticRoute(
            name: 'community.forecast',
            path: '/api/forecast',
            body: 'Forecast',
        );

        $provider = $this->createMock(
            RouteRegistrationsProviderInterface::class,
        );

        $provider->method('routes')
            ->willReturn([$route]);

        $provider->expects($this->never())
            ->method('registrations');

        $router = new Router(
            modules: [],
            controllerRoutes: $provider,
        );

        $this->assertSame([$route], $router->routes());

        $this->assertSame(
            '/api/forecast',
            $router->generateUri('community.forecast'),
        );

        $response = $router->handle(
            Request::create('/api/forecast', 'GET'),
        );

        $this->assertSame(200, $response->getStatusCode());
    }
}
