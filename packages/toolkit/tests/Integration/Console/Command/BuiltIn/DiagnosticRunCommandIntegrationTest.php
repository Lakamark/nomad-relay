<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;

/**
 * Tests diagnostic command integration with the Core console
 * factory and Symfony Console application.
 */
final class DiagnosticRunCommandIntegrationTest extends TestBase
{
    /**
     * Verifies that the diagnostic command is registered under
     * its public name and preserves the supplied instance.
     */
    public function testRegistersDiagnosticRunCommand(): void
    {
        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [],
        );

        $application = $this->createConsoleApplication($command);

        $this->assertTrue(
            $application->has('diagnostic:run'),
        );

        $this->assertSame(
            $command,
            $application->get('diagnostic:run'),
        );
    }

    /**
     * Verifies that the command list exposes the diagnostic
     * command and its description without running inspections.
     */
    public function testListsDiagnosticRunCommandWithoutInspectingDiagnostics(): void
    {
        $diagnostic = FakeDiagnostic::empty();

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [$diagnostic],
        );

        $application = $this->createConsoleApplication($command);

        $this->assertSame(0, $diagnostic->inspectionCount());

        $tester = $this->console
            ->createApplicationTester($application);

        $statusCode = $tester->run([
            'command' => 'list',
        ]);

        $output = $tester->getDisplay();

        $this->assertSame(Command::SUCCESS, $statusCode);

        $this->assertStringContainsString(
            'diagnostic:run',
            $output,
        );

        $this->assertStringContainsString(
            'Runs application diagnostics.',
            $output,
        );

        $this->assertSame(0, $diagnostic->inspectionCount());
    }

    /**
     * Verifies that the console application propagates the expected
     * exit code when executing the diagnostic command by name.
     *
     * @param list<FakeDiagnostic> $diagnostics
     */
    #[DataProvider('diagnosticExecutionProvider')]
    public function testExecutesDiagnosticCommandThroughConsoleApplication(
        array $diagnostics,
        int $expectedExitCode,
    ): void {
        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: $diagnostics,
        );

        $application = $this->createConsoleApplication($command);

        $tester = $this->console
            ->createApplicationTester($application);

        foreach ($diagnostics as $diagnostic) {
            $this->assertSame(0, $diagnostic->inspectionCount());
        }

        $statusCode = $tester->run([
            'command' => 'diagnostic:run',
        ]);

        $this->assertSame($expectedExitCode, $statusCode);

        foreach ($diagnostics as $diagnostic) {
            $this->assertSame(1, $diagnostic->inspectionCount());
        }
    }

    /**
     * Provides diagnostic execution scenarios and their expected
     * console application exit codes.
     *
     * @return iterable<string, array{list<FakeDiagnostic>, int}>
     */
    public static function diagnosticExecutionProvider(): iterable
    {
        yield 'no registered diagnostics' => [
            [],
            Command::SUCCESS,
        ];

        yield 'silent diagnostic' => [
            [
                FakeDiagnostic::empty(),
            ],
            Command::SUCCESS,
        ];

        yield 'successful diagnostic' => [
            [
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::configurationValid(),
                ),
            ],
            Command::SUCCESS,
        ];

        yield 'informational diagnostic' => [
            [
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::cacheEnabled(),
                ),
            ],
            Command::SUCCESS,
        ];

        yield 'warning diagnostic' => [
            [
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::cacheExpired(),
                ),
            ],
            Command::SUCCESS,
        ];

        yield 'error diagnostic' => [
            [
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::serviceUnavailable(),
                ),
            ],
            Command::FAILURE,
        ];

        yield 'mixed diagnostic report containing an error' => [
            [
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::configurationValid(),
                ),
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::serviceUnavailable(),
                ),
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::cacheExpired(),
                ),
                FakeDiagnostic::withResults(
                    DiagnosticResultFixture::cacheEnabled(),
                ),
            ],
            Command::FAILURE,
        ];

        yield 'diagnostic execution failure' => [
            [
                FakeDiagnostic::failing(
                    new RuntimeException('Weather service unavailable.'),
                ),
            ],
            Command::FAILURE,
        ];
    }

    /**
     * Creates a console application with the supplied diagnostic
     * command registered through the Core console factory.
     */
    private function createConsoleApplication(
        DiagnosticRunCommand $command,
    ): Application {
        return new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: 'test',
            commands: [$command],
        );
    }
}
