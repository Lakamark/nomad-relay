<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Command\BuiltIn;

use Generator;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;

/**
 * Tests the application diagnostic execution command.
 */
final class DiagnosticRunCommandTest extends TestBase
{
    /**
     * Verifies that running without registered diagnostics
     * completes successfully and informs the user.
     */
    public function testRunsWithoutRegisteredDiagnostics(): void
    {
        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertStringContainsString(
            'No diagnostics registered.',
            $result->getOutput(),
        );
    }

    /**
     * Verifies that a silent diagnostic is inspected exactly once
     * and produces an explicit empty report message.
     */
    public function testRunsSilentDiagnosticExactlyOnce(): void
    {
        $diagnostic = FakeDiagnostic::empty();

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [$diagnostic],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertSame(1, $diagnostic->inspectionCount());

        $this->assertStringContainsString(
            'No diagnostic results.',
            $result->getOutput(),
        );

        $this->assertStringNotContainsString(
            'No diagnostics registered.',
            $result->getOutput(),
        );
    }

    /**
     * Verifies that a single-pass diagnostic generator is consumed
     * once and that each diagnostic is inspected exactly once.
     */
    public function testConsumesDiagnosticGeneratorOnlyOnce(): void
    {
        $first = FakeDiagnostic::empty();
        $second = FakeDiagnostic::empty();
        $third = FakeDiagnostic::empty();

        $diagnostics = $this->generateDiagnostics(
            $first,
            $second,
            $third,
        );

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: $diagnostics,
        );

        $this->assertSame(0, $first->inspectionCount());
        $this->assertSame(0, $second->inspectionCount());
        $this->assertSame(0, $third->inspectionCount());

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);

        $this->assertSame(
            Command::SUCCESS,
            $result->statusCode,
        );

        $this->assertSame(1, $first->inspectionCount());
        $this->assertSame(1, $second->inspectionCount());
        $this->assertSame(1, $third->inspectionCount());

        $this->assertStringContainsString(
            'No diagnostic results.',
            $result->getOutput(),
        );

        $this->assertStringNotContainsString(
            'No diagnostics registered.',
            $result->getOutput(),
        );
    }

    /**
     * Provides diagnostics through a single-pass generator.
     *
     * @param DiagnosticInterface ...$diagnostics Diagnostics to yield.
     *
     * @return Generator<int, DiagnosticInterface>
     */
    private function generateDiagnostics(
        DiagnosticInterface ...$diagnostics,
    ): Generator {
        foreach ($diagnostics as $diagnostic) {
            yield $diagnostic;
        }
    }

    /**
     * Verifies that a single diagnostic result displays its severity,
     * code and message without triggering an empty report message.
     */
    #[DataProvider('singleDiagnosticResultProvider')]
    public function testDisplaysSingleDiagnosticResult(
        DiagnosticResult $diagnosticResult,
        string $expectedSeverity,
    ): void {
        $diagnostic = FakeDiagnostic::withResults($diagnosticResult);

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [$diagnostic],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);
        $output = $result->getOutput();

        $this->assertSame(1, $diagnostic->inspectionCount());

        $this->assertStringContainsString(
            $expectedSeverity,
            $output,
        );

        $this->assertStringContainsString(
            $diagnosticResult->code,
            $output,
        );

        $this->assertStringContainsString(
            $diagnosticResult->message,
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostics registered.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );
    }

    /**
     * Verifies that the command returns a failure exit code whenever
     * the diagnostic report contains at least one error.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('diagnosticExitCodeProvider')]
    public function testReturnsExpectedExitCode(
        array $results,
        int $expectedExitCode,
    ): void {
        $diagnostic = FakeDiagnostic::withResults(...$results);

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [$diagnostic],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);

        $this->assertSame(
            $expectedExitCode,
            $result->statusCode,
        );

        $this->assertSame(1, $diagnostic->inspectionCount());
    }

    /**
     * Provides individual diagnostic results and their expected
     * console severity labels.
     *
     * @return iterable<string, array{DiagnosticResult, string}>
     */
    public static function singleDiagnosticResultProvider(): iterable
    {
        yield 'successful diagnostic' => [
            DiagnosticResultFixture::configurationValid(),
            'SUCCESS',
        ];

        yield 'informational diagnostic' => [
            DiagnosticResultFixture::cacheEnabled(),
            'INFO',
        ];

        yield 'warning diagnostic' => [
            DiagnosticResultFixture::cacheExpired(),
            'WARNING',
        ];

        yield 'error diagnostic' => [
            DiagnosticResultFixture::serviceUnavailable(),
            'ERROR',
        ];
    }

    /**
     * Provides individual and mixed diagnostic severities
     * with their expected command exit codes.
     *
     * @return iterable<string, array{list<DiagnosticResult>, int}>
     */
    public static function diagnosticExitCodeProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();
        $anotherError = DiagnosticResultFixture::configurationInvalid();

        yield 'single success' => [
            [$success],
            Command::SUCCESS,
        ];

        yield 'single information' => [
            [$info],
            Command::SUCCESS,
        ];

        yield 'single warning' => [
            [$warning],
            Command::SUCCESS,
        ];

        yield 'single error' => [
            [$error],
            Command::FAILURE,
        ];

        yield 'success and information' => [
            [$success, $info],
            Command::SUCCESS,
        ];

        yield 'success and warning' => [
            [$success, $warning],
            Command::SUCCESS,
        ];

        yield 'multiple warnings' => [
            [$warning, $warning],
            Command::SUCCESS,
        ];

        yield 'all non-error severity levels' => [
            [$success, $info, $warning],
            Command::SUCCESS,
        ];

        yield 'error before success' => [
            [$error, $success],
            Command::FAILURE,
        ];

        yield 'error after success' => [
            [$success, $error],
            Command::FAILURE,
        ];

        yield 'error before warning' => [
            [$error, $warning],
            Command::FAILURE,
        ];

        yield 'error after warning' => [
            [$warning, $error],
            Command::FAILURE,
        ];

        yield 'error between successful results' => [
            [$success, $error, $success],
            Command::FAILURE,
        ];

        yield 'multiple different errors' => [
            [$error, $anotherError],
            Command::FAILURE,
        ];

        yield 'repeated identical errors' => [
            [$error, $error, $error],
            Command::FAILURE,
        ];

        yield 'all severity levels' => [
            [$success, $info, $warning, $error],
            Command::FAILURE,
        ];

        yield 'all severity levels in reverse order' => [
            [$error, $warning, $info, $success],
            Command::FAILURE,
        ];
    }
}
