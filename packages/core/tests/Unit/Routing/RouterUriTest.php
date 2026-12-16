<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing;

use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\TestRoutingModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

#[CoversClass(Router::class)]
final class RouterUriTest extends TestCase
{
    public function testGeneratesUriForNamedApplicationRoute(): void
    {
        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $this->assertSame(
            '/dashboard',
            $router->generateUri('app.dashboard'),
        );
    }

    public function testGeneratesUriForNamedModuleRoute(): void
    {
        $definition = new RouteDefinition(
            name: 'module.clock',
            path: '/api/clock',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [
                new TestRoutingModule([$definition]),
            ],
        );

        $this->assertSame(
            '/api/clock',
            $router->generateUri('module.clock'),
        );
    }

    public function testGeneratesUriWithDynamicParameter(): void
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

        $this->assertSame(
            '/api/users/42',
            $router->generateUri(
                'app.users.show',
                ['id' => 42],
            ),
        );
    }

    public function testGeneratesUriWithMultipleDynamicParameters(): void
    {
        $definition = new RouteDefinition(
            name: 'app.users.devices.show',
            path: '/api/users/{userId}/devices/{deviceId}',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $this->assertSame(
            '/api/users/42/devices/7',
            $router->generateUri(
                'app.users.devices.show',
                [
                    'deviceId' => 7,
                    'userId' => 42,
                ],
            ),
        );
    }

    public function testEncodesDynamicParameterInGeneratedUri(): void
    {
        $definition = new RouteDefinition(
            name: 'app.rooms.show',
            path: '/api/rooms/{name}',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $this->assertSame(
            '/api/rooms/Salle%20de%20s%C3%A9jour',
            $router->generateUri(
                'app.rooms.show',
                ['name' => 'Salle de séjour'],
            ),
        );
    }

    public function testGeneratesUriWithQueryParameters(): void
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

        $this->assertSame(
            '/api/users/42?include=devices&page=2',
            $router->generateUri(
                'app.users.show',
                [
                    'id' => 42,
                    'include' => 'devices',
                    'page' => 2,
                ],
            ),
        );
    }

    public function testRejectsUnknownRouteName(): void
    {
        $definition = new RouteDefinition(
            name: 'app.dashboard',
            path: '/dashboard',
            methods: ['GET'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$definition],
        );

        $this->expectException(RouteNotFoundException::class);

        $router->generateUri('app.unknown');
    }

    public function testRejectsMissingMandatoryParameter(): void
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

        $this->expectException(
            MissingMandatoryParametersException::class,
        );

        $router->generateUri('app.users.show');
    }

    public function testRejectsDuplicateRouteNamesWhenGeneratingUri(): void
    {
        $handler = static fn (Request $request): Response =>
        new Response();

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

        $router->generateUri('app.status');
    }

    public function testRejectsMethodConflictsWhenGeneratingUri(): void
    {
        $handler = static fn (Request $request): Response =>
        new Response();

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

        $router->generateUri('app.status');
    }
}
