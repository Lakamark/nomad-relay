<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing;

use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Kernel;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\AnotherRoutingModule;
use NomadRelay\Tests\Fixtures\Modules\TestRoutingModule;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversNothing]
final class RoutingIntegrationTest extends TestCase
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function testHandlesRouteFromEnabledModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'test.routing',
            moduleClass: TestRoutingModule::class,
            origin: ModuleOrigin::Community,
        );

        $module = new TestRoutingModule([
            new RouteDefinition(
                name: 'test.status',
                path: '/api/status',
                methods: ['GET'],
                handler: static fn (Request $request): Response =>
                new Response('OK'),
            ),
        ]);

        $registry = ModuleRegistry::fromDefinitions(
            [$definition],
            ['test.routing'],
        );

        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn($module);

        $loader = new ModuleLoaderFactory($container)->create($registry);

        $kernel = new Kernel($loader);
        $kernel->boot();

        $router = new Router(modules: $loader->modules());

        $response = $router->handle(
            Request::create('/api/status'),
        );

        $this->assertTrue($kernel->isBooted());
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('OK', $response->getContent());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testDoesNotExposeRoutesFromDisabledModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'test.routing',
            moduleClass: TestRoutingModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            [$definition],
            [],
        );

        $container = $this->createMock(ContainerInterface::class);

        $container
            ->expects($this->never())
            ->method('get');

        $loader = new ModuleLoaderFactory($container)->create($registry);

        $kernel = new Kernel($loader);
        $kernel->boot();

        $router = new Router(modules: $loader->modules());

        $response = $router->handle(
            Request::create('/api/status'),
        );

        $this->assertTrue($kernel->isBooted());
        $this->assertSame([], $loader->modules());
        $this->assertSame([], $router->routes());

        $this->assertSame(
            Response::HTTP_NOT_FOUND,
            $response->getStatusCode(),
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsConflictingRoutesFromEnabledModules(): void
    {
        $handler = static fn (Request $request): Response =>
        new Response();

        $firstModule = new TestRoutingModule([
            new RouteDefinition(
                name: 'first.status',
                path: '/api/status',
                methods: ['GET'],
                handler: $handler,
            ),
        ]);

        $secondModule = new AnotherRoutingModule([
            new RouteDefinition(
                name: 'second.status',
                path: '/api/status',
                methods: ['GET'],
                handler: $handler,
            ),
        ]);

        $registry = ModuleRegistry::fromDefinitions(
            [
                new ModuleDefinition(
                    id: 'test.first',
                    moduleClass: TestRoutingModule::class,
                    origin: ModuleOrigin::Community,
                ),
                new ModuleDefinition(
                    id: 'test.second',
                    moduleClass: AnotherRoutingModule::class,
                    origin: ModuleOrigin::Community,
                ),
            ],
            ['test.first', 'test.second'],
        );

        $container = $this->createStub(ContainerInterface::class);

        $container->method('get')->willReturnMap([
            [TestRoutingModule::class, $firstModule],
            [AnotherRoutingModule::class, $secondModule],
        ]);

        $loader = new ModuleLoaderFactory($container)->create($registry);

        $kernel = new Kernel($loader);
        $kernel->boot();

        $router = new Router(modules: $loader->modules());

        $this->assertTrue($kernel->isBooted());

        $this->expectException(ConflictingRouteException::class);

        $router->handle(
            Request::create('/api/status'),
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGeneratesUriFromEnabledModule(): void
    {
        $definition = new ModuleDefinition(
            id: 'test.routing',
            moduleClass: TestRoutingModule::class,
            origin: ModuleOrigin::Community,
        );

        $module = new TestRoutingModule([
            new RouteDefinition(
                name: 'test.users.show',
                path: '/api/users/{id}',
                methods: ['GET'],
                handler: static fn (Request $request): Response =>
                new Response($request->attributes->getString('id')),
            ),
        ]);

        $registry = ModuleRegistry::fromDefinitions(
            [$definition],
            ['test.routing'],
        );

        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn($module);

        $loader = new ModuleLoaderFactory($container)->create($registry);

        $kernel = new Kernel($loader);
        $kernel->boot();

        $router = new Router(modules: $loader->modules());

        $uri = $router->generateUri(
            'test.users.show',
            ['id' => 42],
        );

        $this->assertSame('/api/users/42', $uri);

        $response = $router->handle(
            Request::create($uri),
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('42', $response->getContent());
    }
}
