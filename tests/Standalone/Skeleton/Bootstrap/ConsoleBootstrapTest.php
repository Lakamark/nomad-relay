<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use InvalidArgumentException;
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Verifies the console bootstrap distributed with the
 * standalone Skeleton application.
 */
final class ConsoleBootstrapTest extends TestCase
{
    /**
     * Verifies that application commands declared in the console
     * configuration are registered alongside the default commands.
     */
    public function testRegistersCustomApplicationCommands(): void
    {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepareConsole();
            $workspace->writeModuleConfiguration([]);

            $configuration = <<<'PHP'
            <?php

            declare(strict_types=1);

            use Symfony\Component\Console\Command\Command;

            return [
                new Command('app:ping'),
            ];
            PHP;

            $workspace->writeConsoleConfiguration($configuration);

            $console = require $workspace->directory
                . '/bootstrap/console.php';

            $this->assertInstanceOf(Application::class, $console);

            $this->assertTrue(
                $console->has('app:ping'),
                'The console must register custom application commands.',
            );

            $this->assertTrue($console->has('module:list'));
            $this->assertTrue($console->has('make:module'));
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Verifies that the console bootstrap rejects configuration
     * files that do not return an array.
     */
    public function testRejectsNonArrayConsoleConfiguration(): void
    {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepareConsole();
            $workspace->writeModuleConfiguration([]);

            $workspace->writeConsoleConfiguration(
                "<?php\n\nreturn 'invalid';\n",
            );

            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessageIs(
                'Console configuration must be an array.'
            );

            require $workspace->directory . '/bootstrap/console.php';
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Verifies that the console bootstrap registers the expected
     * Core and Toolkit commands.
     *
     * @param string $name Expected console command name.
     * @param class-string<Command> $commandClass Expected implementation.
     */
    #[DataProvider('defaultCommandProvider')]
    public function testRegistersDefaultConsoleCommands(
        string $name,
        string $commandClass,
    ): void {
        $bootstrapFile = dirname(__DIR__, 4)
            . '/packages/skeleton/bootstrap/console.php';

        $this->assertFileExists($bootstrapFile);

        $console = require $bootstrapFile;

        $this->assertInstanceOf(Application::class, $console);

        $this->assertTrue(
            $console->has($name),
            "The console must register the $name command."
        );

        $this->assertInstanceOf(
            $commandClass,
            $console->find($name),
        );
    }

    /**
     * Verifies that console commands reflect the module configuration
     * supplied by the shared application bootstrap.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testConsoleReflectsModuleActivationState(
        bool $enabled,
        string $expectedState,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepareConsole();
            $workspace->configureStatusModule($enabled);

            $console = require $workspace->directory
                . '/bootstrap/console.php';

            $this->assertInstanceOf(Application::class, $console);

            $modules = new CommandTester(
                $console->find('module:list')
            );

            $this->assertSame(Command::SUCCESS, $modules->execute([]));

            $this->assertMatchesRegularExpression(
                '/nomadrelay\.status\s+built-in\s+' . $expectedState . '\b/',
                $modules->getDisplay(),
            );

            $routes = new CommandTester(
                $console->find('route:list')
            );

            $this->assertSame(Command::SUCCESS, $routes->execute([]));

            if ($enabled) {
                $this->assertStringContainsString(
                    '/api/status',
                    $routes->getDisplay(),
                );
            } else {
                $this->assertStringNotContainsString(
                    '/api/status',
                    $routes->getDisplay(),
                );
            }

            $diagnostics = new CommandTester(
                $console->find('diagnostic:run')
            );

            $this->assertSame(
                Command::SUCCESS,
                $diagnostics->execute([]),
            );

            $this->assertStringContainsString(
                'route.conflicts.none',
                $diagnostics->getDisplay(),
            );
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Provides the default Core and Toolkit console commands.
     *
     * @return iterable<string, array{string, class-string<Command>}>
     */
    public static function defaultCommandProvider(): iterable
    {
        yield 'Core module inspection' => [
            'module:list',
            ModuleListCommand::class,
        ];

        yield 'Core route inspection' => [
            'route:list',
            RouteListCommand::class,
        ];

        yield 'Toolkit application diagnostics' => [
            'diagnostic:run',
            DiagnosticRunCommand::class,
        ];

        yield 'Toolkit module generation' => [
            'make:module',
            MakeModuleCommand::class,
        ];

        yield 'Toolkit controller generation' => [
            'make:controller',
            MakeControllerCommand::class,
        ];
    }

    /**
     * Provides the expected activation states of the status module.
     *
     * @return iterable<string, array{bool, string}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled status module' => [
            true,
            'enabled',
        ];

        yield 'disabled status module' => [
            false,
            'disabled',
        ];
    }
}
