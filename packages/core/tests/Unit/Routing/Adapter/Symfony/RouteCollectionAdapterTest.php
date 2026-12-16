<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Routing\Adapter\Symfony;

use Generator;
use NomadRelay\Routing\Adapter\Symfony\RouteCollectionAdapter;
use NomadRelay\Routing\RouteDefinition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Route;

#[CoversClass(RouteCollectionAdapter::class)]
final class RouteCollectionAdapterTest extends TestCase
{
    public function testConvertsRouteDefinitionToSymfonyRoute(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definition = new RouteDefinition(
            name: 'app.users.index',
            path: '/users',
            methods: ['GET'],
            handler: $handler,
        );

        $adapter = new RouteCollectionAdapter();
        $collection = $adapter->create([$definition]);

        $this->assertCount(1, $collection);

        $route = $collection->get('app.users.index');

        $this->assertInstanceOf(Route::class, $route);
        $this->assertSame('/users', $route->getPath());
        $this->assertSame(['GET'], $route->getMethods());
        $this->assertSame($handler, $route->getDefault('_controller'));
    }

    public function testCreatesAnEmptyRouteCollection(): void
    {
        $adapter = new RouteCollectionAdapter();

        $collection = $adapter->create([]);

        $this->assertCount(0, $collection);
        $this->assertSame([], $collection->all());
    }

    public function testConvertsMultipleRouteDefinitions(): void
    {
        $firstHandler = static fn (Request $request): Response => new Response('Users');
        $secondHandler = static fn (Request $request): Response => new Response('Profiles');

        $definitions = [
            new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $firstHandler,
            ),
            new RouteDefinition(
                name: 'app.profiles.create',
                path: '/profiles',
                methods: ['POST'],
                handler: $secondHandler,
            ),
        ];

        $adapter = new RouteCollectionAdapter();
        $collection = $adapter->create($definitions);

        $this->assertCount(2, $collection);

        $first = $collection->get('app.users.index');
        $second = $collection->get('app.profiles.create');

        $this->assertInstanceOf(Route::class, $first);
        $this->assertInstanceOf(Route::class, $second);

        $this->assertSame('/users', $first->getPath());
        $this->assertSame('/profiles', $second->getPath());

        $this->assertSame(['GET'], $first->getMethods());
        $this->assertSame(['POST'], $second->getMethods());

        $this->assertSame($firstHandler, $first->getDefault('_controller'));
        $this->assertSame($secondHandler, $second->getDefault('_controller'));
    }

    public function testPreservesRouteRegistrationOrder(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = [
            new RouteDefinition(
                name: 'app.users.settings',
                path: '/users/settings',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.users.show',
                path: '/users/{id}',
                methods: ['GET'],
                handler: $handler,
            ),
            new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            ),
        ];

        $adapter = new RouteCollectionAdapter();
        $collection = $adapter->create($definitions);

        $this->assertSame(
            [
                'app.users.settings',
                'app.users.show',
                'app.users.index',
            ],
            array_keys($collection->all()),
        );
    }

    public function testPreservesMultipleHttpMethods(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definition = new RouteDefinition(
            name: 'app.users.update',
            path: '/users/{id}',
            methods: ['PUT', 'PATCH', 'POST'],
            handler: $handler,
        );

        $adapter = new RouteCollectionAdapter();
        $collection = $adapter->create([$definition]);

        $route = $collection->get('app.users.update');

        $this->assertInstanceOf(Route::class, $route);
        $this->assertSame(
            ['PUT', 'PATCH', 'POST'],
            $route->getMethods(),
        );
    }

    public function testPreservesUnrestrictedHttpMethods(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definition = new RouteDefinition(
            name: 'app.webhook',
            path: '/webhook',
            methods: [],
            handler: $handler,
        );

        $adapter = new RouteCollectionAdapter();
        $collection = $adapter->create([$definition]);

        $route = $collection->get('app.webhook');

        $this->assertInstanceOf(Route::class, $route);
        $this->assertSame([], $route->getMethods());
    }

    public function testPreservesDynamicRouteParameters(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definition = new RouteDefinition(
            name: 'app.users.devices.show',
            path: '/users/{userId}/devices/{deviceId}',
            methods: ['GET'],
            handler: $handler,
        );

        $adapter = new RouteCollectionAdapter();
        $collection = $adapter->create([$definition]);

        $route = $collection->get('app.users.devices.show');

        $this->assertInstanceOf(Route::class, $route);

        $this->assertSame(
            '/users/{userId}/devices/{deviceId}',
            $route->getPath(),
        );

        $this->assertSame(
            ['userId', 'deviceId'],
            $route->compile()->getPathVariables(),
        );
    }

    public function testCreatesRouteCollectionFromGenerator(): void
    {
        $handler = static fn (Request $request): Response => new Response();

        $definitions = static function () use ($handler): Generator {
            yield new RouteDefinition(
                name: 'app.users.index',
                path: '/users',
                methods: ['GET'],
                handler: $handler,
            );

            yield new RouteDefinition(
                name: 'app.users.show',
                path: '/users/{id}',
                methods: ['GET'],
                handler: $handler,
            );
        };

        $adapter = new RouteCollectionAdapter();
        $collection = $adapter->create($definitions());

        $this->assertCount(2, $collection);

        $this->assertSame(
            ['app.users.index', 'app.users.show'],
            array_keys($collection->all()),
        );

        $route = $collection->get('app.users.show');

        $this->assertInstanceOf(Route::class, $route);
        $this->assertSame('/users/{id}', $route->getPath());
        $this->assertSame($handler, $route->getDefault('_controller'));
    }
}
