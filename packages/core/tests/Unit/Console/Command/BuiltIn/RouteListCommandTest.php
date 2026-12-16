<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Console\Command\BuiltIn;

use LogicException;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\AnotherRoutingModule;
use NomadRelay\Tests\Fixtures\Modules\TestRoutingModule;
use NomadRelay\Tests\Support\TestBase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests the built-in route listing command.
 */
final class RouteListCommandTest extends TestBase
{
    public function testReportsEmptyRouteCollection(): void
    {
        $router = new Router(
            modules: [],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertStringContainsString(
            'No routes registered.',
            $result->getOutput(),
        );
    }

    public function testListsApplicationRoute(): void
    {
        $route = $this->tools->createStaticRoute(
            name: 'application.status',
            path: '/api/status',
            body: 'OK',
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$route],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertMatchesRegularExpression(
            '/application\.status\s+GET\s+\/api\/status/',
            $result->getOutput(),
        );
    }

    public function testListsRouteWithMultipleHttpMethods(): void
    {
        $route = new RouteDefinition(
            name: 'profile.update',
            path: '/api/profiles/{id}',
            methods: ['put', 'patch'],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$route],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertMatchesRegularExpression(
            '/profile\.update\s+PUT, PATCH\s+\/api\/profiles\/\{id}/',
            $result->getOutput(),
        );
    }

    public function testListsRouteWithoutHttpMethodRestriction(): void
    {
        $route = new RouteDefinition(
            name: 'application.index',
            path: '/',
            methods: [],
            handler: static fn (Request $request): Response =>
            new Response(),
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [$route],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertMatchesRegularExpression(
            '/application\.index\s+ANY\s+\//',
            $result->getOutput(),
        );
    }

    public function testListsApplicationAndModuleRoutesInCollectionOrder(): void
    {
        $applicationRoute = $this->tools->createStaticRoute(
            name: 'application.index',
            path: '/',
            body: 'Application',
        );

        $firstModuleRoute = $this->tools->createStaticRoute(
            name: 'system.status',
            path: '/api/status',
            body: 'System',
        );

        $secondModuleRoute = $this->tools->createStaticRoute(
            name: 'clock.index',
            path: '/api/clock',
            body: 'Clock',
        );

        $router = new Router(
            modules: [
                new TestRoutingModule(
                    definitions: [$firstModuleRoute],
                ),
                new AnotherRoutingModule(
                    definitions: [$secondModuleRoute],
                ),
            ],
            applicationRoutes: [$applicationRoute],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertMatchesRegularExpression(
            '/application\.index\s+GET\s+\/'
            . '.*system\.status\s+GET\s+\/api\/status'
            . '.*clock\.index\s+GET\s+\/api\/clock/s',
            $result->getOutput(),
        );
    }

    public function testPropagatesDuplicateRouteNameException(): void
    {
        $firstRoute = $this->tools->createStaticRoute(
            name: 'application.status',
            path: '/api/status',
            body: 'First',
        );

        $secondRoute = $this->tools->createStaticRoute(
            name: 'application.status',
            path: '/api/health',
            body: 'Second',
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [
                $firstRoute,
                $secondRoute,
            ],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $this->expectException(
            DuplicateRouteNameException::class,
        );

        $tester->run();
    }

    public function testPropagatesConflictingRouteException(): void
    {
        $firstRoute = $this->tools->createStaticRoute(
            name: 'application.status',
            path: '/api/status',
            body: 'First',
        );

        $secondRoute = $this->tools->createStaticRoute(
            name: 'system.status',
            path: '/api/status',
            body: 'Second',
        );

        $router = new Router(
            modules: [],
            applicationRoutes: [
                $firstRoute,
                $secondRoute,
            ],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $this->expectException(
            ConflictingRouteException::class,
        );

        $tester->run();
    }

    public function testListsModuleRoutesWithoutLoadingModule(): void
    {
        $route = new RouteDefinition(
            name: 'system.status',
            path: '/api/status',
            methods: ['GET'],
            handler: static function (Request $request): Response {
                throw new LogicException(
                    'The route handler must not be executed.',
                );
            },
        );

        $module = $this->createMockForIntersectionOfInterfaces([
            ModuleInterface::class,
            RoutesProviderInterface::class,
        ]);

        $module->expects($this->never())
            ->method('load');

        $module->expects($this->once())
            ->method('routes')
            ->willReturn([$route]);

        $this->assertInstanceOf(
            ModuleInterface::class,
            $module,
        );

        $router = new Router(
            modules: [$module],
        );

        $command = new RouteListCommand(
            router: $router,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertMatchesRegularExpression(
            '/system\.status\s+GET\s+\/api\/status/',
            $result->getOutput(),
        );
    }
}
