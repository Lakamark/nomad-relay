<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Routing\Controller\ControllerDiscovery;
use NomadRelay\Routing\Controller\ControllerResolver;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use Symfony\Component\Console\Command\Command;

/**
 * Tests the integration of the built-in route listing command
 * with the console application.
 */
final class RouteListCommandIntegrationTest extends TestBase
{
    public function testExecutesExplicitlyRegisteredBuiltInCommand(): void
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

        $factory = new ConsoleFactory();

        $application = $factory->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );

        $tester = $this->tools
            ->console()
            ->createApplicationTester($application);

        $statusCode = $tester->run(
            ['command' => 'route:list'],
            [
                'interactive' => false,
                'decorated' => false,
            ],
        );

        $this->assertSame(
            Command::SUCCESS,
            $statusCode,
        );

        $this->assertSame(
            $command,
            $application->get('route:list'),
        );

        $this->assertMatchesRegularExpression(
            '/application\.status\s+GET\s+\/api\/status/',
            $tester->getDisplay(true),
        );
    }

    public function testListsDiscoveredControllerRoutes(): void
    {
        $container = $this->tools->createContainer([
            WeatherService::class => new WeatherService('Montreal'),
        ]);

        $modules = [new WeatherModule()];

        $provider = new ControllerRouteProvider(
            new ControllerDiscovery(),
            new ControllerResolver($container),
        );

        $collection = new ControllerRouteCollection(
            $modules,
            $provider,
        );

        $router = new Router(
            modules: $modules,
            controllerRoutes: $collection,
        );

        $command = new RouteListCommand($router);

        $application = new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: '0.1.0',
            commands: [$command],
        );

        $tester = $this->tools
            ->console()
            ->createApplicationTester($application);

        $statusCode = $tester->run(
            ['command' => 'route:list'],
            [
                'interactive' => false,
                'decorated' => false,
            ],
        );

        $this->assertSame(Command::SUCCESS, $statusCode);

        $display = $tester->getDisplay(true);

        $this->assertMatchesRegularExpression(
            '/weather\.forecast\.index\s+GET\s+\/api\/weather\/forecast/',
            $display,
        );

        $this->assertMatchesRegularExpression(
            '/weather\.history\.index\s+GET\s+\/api\/weather\/history/',
            $display,
        );
    }
}
