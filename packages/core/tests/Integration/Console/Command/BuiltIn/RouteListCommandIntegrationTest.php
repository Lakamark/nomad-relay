<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Routing\Router;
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
}
