<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Console\Command\BuiltIn;

use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;

/**
 * Tests the built-in module listing command.
 */
final class ModuleListCommandTest extends TestBase
{
    public function testReportsEmptyModuleRegistry(): void
    {
        $registry = new ModuleRegistry();

        $command = new ModuleListCommand(
            registry: $registry,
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
            'No modules registered.',
            $result->getOutput(),
        );
    }

    public function testListsRegisteredEnabledModule(): void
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

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertMatchesRegularExpression(
            '/nomadrelay\.test\s+built-in\s+enabled/',
            $result->getOutput(),
        );
    }

    public function testListsRegisteredDisabledModule(): void
    {
        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                new ModuleDefinition(
                    id: 'community.test',
                    moduleClass: TestModule::class,
                    origin: ModuleOrigin::Community,
                ),
            ],
            enabledModuleIds: [],
        );

        $command = new ModuleListCommand(
            registry: $registry,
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
            '/community\.test\s+community\s+disabled/',
            $result->getOutput(),
        );
    }

    public function testListsModulesInRegistrationOrder(): void
    {
        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                new ModuleDefinition(
                    id: 'community.weather',
                    moduleClass: TestModule::class,
                    origin: ModuleOrigin::Community,
                ),
                new ModuleDefinition(
                    id: 'nomadrelay.system',
                    moduleClass: TestModule::class,
                    origin: ModuleOrigin::BuiltIn,
                ),
                new ModuleDefinition(
                    id: 'nomadrelay.clock',
                    moduleClass: TestModule::class,
                    origin: ModuleOrigin::BuiltIn,
                ),
            ],
            enabledModuleIds: [
                'nomadrelay.clock',
                'nomadrelay.system',
            ],
        );

        $command = new ModuleListCommand(
            registry: $registry,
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
            '/community\.weather\s+community\s+disabled'
            . '.*nomadrelay\.system\s+built-in\s+enabled'
            . '.*nomadrelay\.clock\s+built-in\s+enabled/s',
            $result->getOutput(),
        );
    }

    public function testPreservesModuleRegistryState(): void
    {
        $firstDefinition = new ModuleDefinition(
            id: 'nomadrelay.test',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::BuiltIn,
        );

        $secondDefinition = new ModuleDefinition(
            id: 'community.test',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                $firstDefinition,
                $secondDefinition,
            ],
            enabledModuleIds: ['nomadrelay.test'],
        );

        $command = new ModuleListCommand(
            registry: $registry,
        );

        $tester = $this->tools
            ->console()
            ->createCommandTester($command);

        $result = $tester->run();

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertSame(
            [$firstDefinition, $secondDefinition],
            $registry->definitions(),
        );

        $this->assertTrue(
            $registry->isEnabled('nomadrelay.test'),
        );

        $this->assertFalse(
            $registry->isEnabled('community.test'),
        );
    }

    /**
     * Verifies that the command can inspect registered modules
     * through a read-only registry view.
     *
     * @param bool $enabled Initial module activation state.
     * @param string $expectedStatus Expected status in the console output.
     */
    #[DataProvider('moduleRegistryViewProvider')]
    public function testListsModulesThroughReadOnlyRegistryView(
        bool $enabled,
        string $expectedStatus,
    ): void {
        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                new ModuleDefinition(
                    id: 'community.weather',
                    moduleClass: TestModule::class,
                    origin: ModuleOrigin::Community,
                ),
            ],
            enabledModuleIds: $enabled ? ['community.weather'] : [],
        );

        $view = new ModuleRegistryView($registry);

        $command = new ModuleListCommand(
            registry: $view,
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
            '/community\.weather\s+community\s+' . $expectedStatus . '\b/',
            $result->getOutput(),
        );
    }

    /**
     * Provides module activation states and their expected
     * representation in the module listing command.
     *
     * @return iterable<string, array{bool, string}>
     */
    public static function moduleRegistryViewProvider(): iterable
    {
        yield 'enabled module through read-only view' => [
            true,
            'enabled',
        ];

        yield 'disabled module through read-only view' => [
            false,
            'disabled',
        ];
    }
}
