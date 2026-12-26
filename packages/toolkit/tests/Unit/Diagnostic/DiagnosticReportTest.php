<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the inspection and integrity of diagnostic reports.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportTest extends TestCase
{
    /**
     * Verifies that report emptiness depends exclusively
     * on the presence of diagnostic results.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportEmptinessProvider')]
    public function testDeterminesWhetherReportIsEmpty(
        array $results,
        bool $expected,
    ): void {
        $report = new DiagnosticReport($results);

        $this->assertSame($expected, $report->isEmpty());
    }

    /**
     * Verifies that both native and explicit counting return
     * the total number of results, including duplicate instances.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportCountProvider')]
    public function testCountsDiagnosticResults(
        array $results,
        int $expectedCount,
    ): void {
        $report = new DiagnosticReport($results);

        $this->assertSame($expectedCount, count($report));
        $this->assertSame($expectedCount, $report->count());
    }

    /**
     * Verifies that repeated iterations preserve the original
     * result instances, their order, keys and duplicates.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportIterationProvider')]
    public function testPreservesResultsAcrossRepeatedIterations(
        array $results,
    ): void {
        $report = new DiagnosticReport($results);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $collected = [];

            foreach ($report as $key => $result) {
                $collected[$key] = $result;
            }

            $this->assertSame($results, $collected);
            $this->assertSame(count($results), count($report));
        }

        $this->assertSame($results, $report->results);
    }

    /**
     * Verifies whether the report contains at least one
     * diagnostic result with the requested severity.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportSeverityProvider')]
    public function testDeterminesWhetherReportHasSeverity(
        array $results,
        DiagnosticSeverity $severity,
        bool $expected,
    ): void {
        $report = new DiagnosticReport($results);

        $this->assertSame(
            $expected,
            $report->hasSeverity($severity),
        );
    }

    /**
     * Verifies that the report detects the presence of errors
     * independently of other severity levels.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportErrorsAndWarningsProvider')]
    public function testDeterminesWhetherReportHasErrors(
        array $results,
        bool $expectedErrors,
        bool $expectedWarnings,
    ): void {
        $report = new DiagnosticReport($results);

        $this->assertSame($expectedErrors, $report->hasErrors());
    }

    /**
     * Verifies that the report detects the presence of warnings
     * independently of other severity levels.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportErrorsAndWarningsProvider')]
    public function testDeterminesWhetherReportHasWarnings(
        array $results,
        bool $expectedErrors,
        bool $expectedWarnings,
    ): void {
        $report = new DiagnosticReport($results);

        $this->assertSame($expectedWarnings, $report->hasWarnings());
    }

    /**
     * Verifies that filtering creates an independent report while
     * preserving result identity, order and duplicate instances.
     *
     * @param list<DiagnosticResult> $results
     * @param list<DiagnosticResult> $expectedResults
     */
    #[DataProvider('reportFilterBySeverityProvider')]
    public function testFiltersResultsBySeverity(
        array $results,
        DiagnosticSeverity $severity,
        array $expectedResults,
    ): void {
        $report = new DiagnosticReport($results);

        $filtered = $report->filterBySeverity($severity);

        $this->assertNotSame($report, $filtered);

        $this->assertSame($expectedResults, $filtered->results);
        $this->assertCount(count($expectedResults), $filtered);

        $this->assertSame($results, $report->results);
        $this->assertCount(count($results), $report);
    }

    /**
     * Provides empty and populated diagnostic reports
     * covering every supported severity.
     *
     * @return iterable<string, array{list<DiagnosticResult>, bool}>
     */
    public static function reportEmptinessProvider(): iterable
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

        yield 'empty report' => [
            [],
            true,
        ];

        yield 'single success' => [
            [$success],
            false,
        ];

        yield 'single information' => [
            [$info],
            false,
        ];

        yield 'single warning' => [
            [$warning],
            false,
        ];

        yield 'single error' => [
            [$error],
            false,
        ];

        yield 'mixed severity levels' => [
            [$success, $info, $warning, $error],
            false,
        ];

        yield 'repeated result instances' => [
            [$warning, $warning],
            false,
        ];
    }

    /**
     * Provides diagnostic collections with different sizes,
     * severity levels and repeated result instances.
     *
     * @return iterable<string, array{list<DiagnosticResult>, int}>
     */
    public static function reportCountProvider(): iterable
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

        yield 'empty report' => [
            [],
            0,
        ];

        yield 'single result' => [
            [$success],
            1,
        ];

        yield 'two different results' => [
            [$info, $warning],
            2,
        ];

        yield 'all severity levels' => [
            [$success, $info, $warning, $error],
            4,
        ];

        yield 'repeated identical instances' => [
            [$warning, $warning, $warning],
            3,
        ];

        yield 'mixed results with duplicates' => [
            [$success, $error, $warning, $error, $success],
            5,
        ];
    }

    /**
     * Provides diagnostic collections for verifying iteration
     * order, object identity and duplicate preservation.
     *
     * @return iterable<string, array{list<DiagnosticResult>}>
     */
    public static function reportIterationProvider(): iterable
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

        yield 'empty report' => [
            [],
        ];

        yield 'single result' => [
            [$success],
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

        yield 'repeated identical instances' => [
            [$warning, $warning, $warning],
        ];

        yield 'non-consecutive duplicate instances' => [
            [$success, $error, $warning, $error, $success],
        ];
    }

    /**
     * Provides diagnostic collections covering the presence
     * and absence of each supported severity.
     *
     * @return iterable<string, array{
     *     list<DiagnosticResult>,
     *     DiagnosticSeverity,
     *     bool
     * }>
     */
    public static function reportSeverityProvider(): iterable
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

        foreach (DiagnosticSeverity::cases() as $severity) {
            yield 'empty report without ' . $severity->value => [
                [],
                $severity,
                false,
            ];
        }

        yield 'success is present' => [
            [$info, $success],
            DiagnosticSeverity::Success,
            true,
        ];

        yield 'information is present' => [
            [$success, $info],
            DiagnosticSeverity::Info,
            true,
        ];

        yield 'warning is present' => [
            [$success, $warning],
            DiagnosticSeverity::Warning,
            true,
        ];

        yield 'error is present' => [
            [$success, $info, $warning, $error],
            DiagnosticSeverity::Error,
            true,
        ];

        yield 'success is absent' => [
            [$info, $warning, $error],
            DiagnosticSeverity::Success,
            false,
        ];

        yield 'information is absent' => [
            [$success, $warning, $error],
            DiagnosticSeverity::Info,
            false,
        ];

        yield 'warning is absent' => [
            [$success, $info, $error],
            DiagnosticSeverity::Warning,
            false,
        ];

        yield 'error is absent' => [
            [$success, $info, $warning],
            DiagnosticSeverity::Error,
            false,
        ];

        yield 'repeated matching severity' => [
            [$warning, $warning, $warning],
            DiagnosticSeverity::Warning,
            true,
        ];

        yield 'repeated non-matching severity' => [
            [$warning, $warning, $warning],
            DiagnosticSeverity::Error,
            false,
        ];
    }

    /**
     * Provides diagnostic collections with independent combinations
     * of errors, warnings and non-critical severity levels.
     *
     * @return iterable<string, array{list<DiagnosticResult>, bool, bool}>
     */
    public static function reportErrorsAndWarningsProvider(): iterable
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

        yield 'empty report' => [
            [],
            false,
            false,
        ];

        yield 'success only' => [
            [$success],
            false,
            false,
        ];

        yield 'information only' => [
            [$info],
            false,
            false,
        ];

        yield 'warning only' => [
            [$warning],
            false,
            true,
        ];

        yield 'error only' => [
            [$error],
            true,
            false,
        ];

        yield 'success and information' => [
            [$success, $info],
            false,
            false,
        ];

        yield 'success and warning' => [
            [$success, $warning],
            false,
            true,
        ];

        yield 'information and error' => [
            [$info, $error],
            true,
            false,
        ];

        yield 'warning and error' => [
            [$warning, $error],
            true,
            true,
        ];

        yield 'error followed by warning' => [
            [$error, $warning],
            true,
            true,
        ];

        yield 'all severity levels' => [
            [$success, $info, $warning, $error],
            true,
            true,
        ];

        yield 'repeated warnings' => [
            [$warning, $warning],
            false,
            true,
        ];

        yield 'repeated errors' => [
            [$error, $error],
            true,
            false,
        ];
    }

    /**
     * Provides diagnostic collections for verifying severity
     * filtering and preservation of the original report.
     *
     * @return iterable<string, array{
     *     list<DiagnosticResult>,
     *     DiagnosticSeverity,
     *     list<DiagnosticResult>
     * }>
     */
    public static function reportFilterBySeverityProvider(): iterable
    {
        $success = DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );

        $info = DiagnosticResult::info(
            code: 'weather.cache.enabled',
            message: 'Weather caching is enabled.',
        );

        $firstWarning = DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );

        $secondWarning = DiagnosticResult::warning(
            code: 'weather.cache.outdated',
            message: 'Weather cache is outdated.',
        );

        $firstError = DiagnosticResult::error(
            code: 'weather.service.unavailable',
            message: 'Weather service is unavailable.',
        );

        $secondError = DiagnosticResult::error(
            code: 'weather.configuration.invalid',
            message: 'Weather configuration is invalid.',
        );

        foreach (DiagnosticSeverity::cases() as $severity) {
            yield 'empty report filtered by ' . $severity->value => [
                [],
                $severity,
                [],
            ];
        }

        yield 'filter successful results' => [
            [$info, $success, $firstWarning],
            DiagnosticSeverity::Success,
            [$success],
        ];

        yield 'filter informational results' => [
            [$success, $info, $firstError],
            DiagnosticSeverity::Info,
            [$info],
        ];

        yield 'filter warnings in original order' => [
            [$success, $firstWarning, $info, $secondWarning],
            DiagnosticSeverity::Warning,
            [$firstWarning, $secondWarning],
        ];

        yield 'filter errors in original order' => [
            [$firstError, $info, $success, $secondError],
            DiagnosticSeverity::Error,
            [$firstError, $secondError],
        ];

        yield 'preserve reverse insertion order' => [
            [$secondError, $firstWarning, $firstError],
            DiagnosticSeverity::Error,
            [$secondError, $firstError],
        ];

        yield 'no matching severity' => [
            [$success, $info, $firstWarning],
            DiagnosticSeverity::Error,
            [],
        ];

        yield 'all results match' => [
            [$firstWarning, $secondWarning],
            DiagnosticSeverity::Warning,
            [$firstWarning, $secondWarning],
        ];

        yield 'preserve consecutive duplicate instances' => [
            [$firstWarning, $firstWarning, $success],
            DiagnosticSeverity::Warning,
            [$firstWarning, $firstWarning],
        ];

        yield 'preserve non-consecutive duplicate instances' => [
            [$firstError, $info, $secondError, $success, $firstError],
            DiagnosticSeverity::Error,
            [$firstError, $secondError, $firstError],
        ];

        yield 'reindex filtered results' => [
            [$success, $info, $firstWarning, $firstError],
            DiagnosticSeverity::Warning,
            [$firstWarning],
        ];
    }
}
