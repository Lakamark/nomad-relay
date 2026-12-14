<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use NomadRelay\Tests\Support\TestBase;
use Symfony\Component\Console\Command\Command;

/**
 * Tests the integration of the built-in module listing command
 * with the console application.
 */
final class ModuleListCommandIntegrationTest extends TestBase
{
    public function testExecutesExplicitlyRegisteredBuiltInCommand(): void
    {
        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                new ModuleDefinition(
                    id: 'nomadrelay.test',
                    moduleClass: TestModule::class,
                    origin: ModuleOrigin::BuiltIn,
                ),
            ],
            enabledModuleIds: ['nomadrelay.test'],
        );

        $command = new ModuleListCommand(
            registry: $registry,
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
            ['command' => 'module:list'],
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
            $application->get('module:list'),
        );

        $this->assertMatchesRegularExpression(
            '/nomadrelay\.test\s+built-in\s+enabled/',
            $tester->getDisplay(true),
        );
    }
}
