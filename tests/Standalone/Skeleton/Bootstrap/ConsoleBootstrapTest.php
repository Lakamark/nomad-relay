<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;

/**
 * Verifies the console bootstrap distributed with the
 * standalone Skeleton application.
 */
final class ConsoleBootstrapTest extends TestCase
{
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
    }
}
