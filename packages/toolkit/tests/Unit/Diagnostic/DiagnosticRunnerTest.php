<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests result collection for individual diagnostics.
 */
#[CoversClass(DiagnosticRunner::class)]
final class DiagnosticRunnerTest extends TestCase
{
    /**
     * Verifies that running an empty collection of diagnostics
     * produces an empty report.
     */
    public function testReturnsEmptyReportWithoutDiagnostics(): void
    {
        $runner = new DiagnosticRunner();

        $report = $runner->run([]);

        $this->assertInstanceOf(DiagnosticReport::class, $report);
        $this->assertSame([], $report->results);
    }

    /**
     * Verifies that a diagnostic producing no results
     * leaves the report empty.
     */
    public function testAcceptsDiagnosticWithoutResults(): void
    {
        $diagnostic = FakeDiagnostic::empty();

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertSame([], $report->results);
    }

    /**
     * Verifies that the runner preserves the original diagnostic
     * result regardless of its severity.
     */
    #[DataProvider('singleDiagnosticResultProvider')]
    public function testCollectsSingleDiagnosticResult(
        DiagnosticResult $result,
    ): void {
        $diagnostic = FakeDiagnostic::withResults($result);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(1, $report->results);
        $this->assertSame($result, $report->results[0]);
    }

    /**
     * Verifies that multiple results from a single diagnostic
     * preserve their original instances and order.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('multipleDiagnosticResultsProvider')]
    public function testCollectsMultipleDiagnosticResults(
        array $results,
    ): void {
        $diagnostic = FakeDiagnostic::withResults(...$results);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(count($results), $report->results);
        $this->assertSame($results, $report->results);
    }

    /**
     * Provides individual diagnostic results
     * covering every supported severity.
     *
     * @return iterable<string, array{DiagnosticResult}>
     */
    public static function singleDiagnosticResultProvider(): iterable
    {
        yield 'successful diagnostic' => [
            DiagnosticResult::success(
                code: 'weather.configuration.valid',
                message: 'Weather configuration is valid.',
            ),
        ];

        yield 'informational diagnostic' => [
            DiagnosticResult::info(
                code: 'weather.cache.enabled',
                message: 'Weather caching is enabled.',
            ),
        ];

        yield 'warning diagnostic' => [
            DiagnosticResult::warning(
                code: 'weather.cache.expired',
                message: 'Weather cache has expired.',
            ),
        ];

        yield 'error diagnostic' => [
            DiagnosticResult::error(
                code: 'weather.configuration.invalid',
                message: 'Weather configuration is invalid.',
            ),
        ];
    }

    /**
     * Provides combinations of diagnostic results with
     * different severities and execution orders.
     *
     * @return iterable<string, array{list<DiagnosticResult>}>
     */
    public static function multipleDiagnosticResultsProvider(): iterable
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

        yield 'success followed by information' => [
            [$success, $info],
        ];

        yield 'warning followed by error' => [
            [$warning, $error],
        ];

        yield 'all severity levels' => [
            [$success, $info, $warning, $error],
        ];

        yield 'reverse severity order' => [
            [$error, $warning, $info, $success],
        ];

        yield 'mixed severity order' => [
            [$warning, $success, $error, $info],
        ];

        yield 'repeated result instances' => [
            [$warning, $error, $warning],
        ];
    }
}
