<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\RecordingDiagnostic;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests execution order across multiple diagnostics.
 */
#[CoversClass(DiagnosticRunner::class)]
final class DiagnosticRunnerExecutionOrderTest extends TestCase
{
    /**
     * Verifies that diagnostics execute exactly once in their supplied
     * order, including diagnostics that produce no results.
     *
     * @param list<DiagnosticResult> $firstResults
     * @param list<DiagnosticResult> $lastResults
     * @param list<DiagnosticResult> $expectedResults
     */
    #[DataProvider('orderedDiagnosticsProvider')]
    public function testPreservesDiagnosticExecutionOrder(
        array $firstResults,
        array $lastResults,
        array $expectedResults,
    ): void {
        $executionLog = [];

        $diagnostics = [
            new RecordingDiagnostic('first', $executionLog, $firstResults),
            new RecordingDiagnostic('silent', $executionLog, []),
            new RecordingDiagnostic('last', $executionLog, $lastResults),
        ];

        $runner = new DiagnosticRunner();

        $report = $runner->run($diagnostics);

        $this->assertSame(
            ['first', 'silent', 'last'],
            $executionLog,
        );

        $this->assertSame($expectedResults, $report->results);
    }

    /**
     * Provides diagnostic sequences containing a silent diagnostic
     * between two diagnostics producing results.
     *
     * @return iterable<string, array{
     *     list<DiagnosticResult>,
     *     list<DiagnosticResult>,
     *     list<DiagnosticResult>
     * }>
     */
    public static function orderedDiagnosticsProvider(): iterable
    {
        $success = DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );

        $info = DiagnosticResult::info(
            code: 'weather.cache.enabled',
            message: 'Weather caching is enabled.',
        );

        $warning = DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );

        $error = DiagnosticResult::error(
            code: 'weather.service.unavailable',
            message: 'Weather service is unavailable.',
        );

        yield 'single results around silent diagnostic' => [
            [$success],
            [$warning],
            [$success, $warning],
        ];

        yield 'multiple results around silent diagnostic' => [
            [$success, $info],
            [$warning, $error],
            [$success, $info, $warning, $error],
        ];

        yield 'error does not interrupt execution' => [
            [$error],
            [$success],
            [$error, $success],
        ];

        yield 'mixed severity order is preserved' => [
            [$warning, $success],
            [$error, $info],
            [$warning, $success, $error, $info],
        ];

        yield 'repeated results across diagnostics' => [
            [$warning],
            [$warning],
            [$warning, $warning],
        ];
    }
}
