<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use Generator;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\GeneratorDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\MultipleResultsDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\RecordingDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\SingleResultDiagnostic;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the execution and aggregation of application diagnostics.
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
        $diagnostic = new MultipleResultsDiagnostic([]);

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
        $diagnostic = new SingleResultDiagnostic($result);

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
        $diagnostic = new MultipleResultsDiagnostic($results);

        $runner = new DiagnosticRunner();

        $report = $runner->run([$diagnostic]);

        $this->assertCount(count($results), $report->results);
        $this->assertSame($results, $report->results);
    }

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
     * Verifies that the runner supports single-pass generators
     * for diagnostic collections and inspection results.
     */
    #[DataProvider('singlePassGeneratorProvider')]
    public function testSupportsSinglePassGenerators(
        bool $useDiagnosticGenerator,
        bool $useResultGenerator,
    ): void {
        $success = DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );

        $warning = DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );

        $error = DiagnosticResult::error(
            code: 'weather.service.unavailable',
            message: 'Weather service is unavailable.',
        );

        $diagnostics = [
            $useResultGenerator
                ? new GeneratorDiagnostic(
                    $this->generateResults([$success, $warning]),
                )
                : new MultipleResultsDiagnostic([$success, $warning]),

            $useResultGenerator
                ? new GeneratorDiagnostic(
                    $this->generateResults([$error]),
                )
                : new SingleResultDiagnostic($error),
        ];

        $runner = new DiagnosticRunner();

        $report = $runner->run(
            $useDiagnosticGenerator
                ? $this->generateDiagnostics($diagnostics)
                : $diagnostics,
        );

        $this->assertCount(3, $report->results);

        $this->assertSame(
            [$success, $warning, $error],
            $report->results,
        );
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

    /**
     * Provides combinations of single-pass diagnostic collections
     * and inspection results.
     *
     * @return iterable<string, array{bool, bool}>
     */
    public static function singlePassGeneratorProvider(): iterable
    {
        yield 'single-pass diagnostic collection' => [
            true,
            false,
        ];

        yield 'single-pass inspection results' => [
            false,
            true,
        ];

        yield 'single-pass diagnostics and inspection results' => [
            true,
            true,
        ];
    }

    /**
     * Produces a single-pass generator of diagnostics.
     *
     * @param list<DiagnosticInterface> $diagnostics
     *
     * @return Generator<int, DiagnosticInterface, mixed, void>
     */
    private function generateDiagnostics(array $diagnostics): Generator
    {
        yield from $diagnostics;
    }

    /**
     * Produces a single-pass generator of diagnostic results.
     *
     * @param list<DiagnosticResult> $results
     *
     * @return Generator<int, DiagnosticResult, mixed, void>
     */
    private function generateResults(array $results): Generator
    {
        yield from $results;
    }
}
