<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests severity filtering and preservation of the original report.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportFilteringTest extends TestCase
{
    /**
     * Verifies that filtering the same report by different severities
     * produces independent reports while preserving the original
     * results and their instances.
     */
    public function testCreatesIndependentFilteredReports(): void
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $firstWarning = DiagnosticResultFixture::cacheExpired();
        $secondWarning = DiagnosticResultFixture::cacheOutdated();
        $firstError = DiagnosticResultFixture::serviceUnavailable();
        $secondError = DiagnosticResultFixture::configurationInvalid();

        $results = [
            $success,
            $firstWarning,
            $firstError,
            $info,
            $secondWarning,
            $secondError,
        ];

        $report = new DiagnosticReport($results);

        $warnings = $report->filterBySeverity(DiagnosticSeverity::Warning);
        $errors = $report->filterBySeverity(DiagnosticSeverity::Error);

        $this->assertNotSame($report, $warnings);
        $this->assertNotSame($report, $errors);
        $this->assertNotSame($warnings, $errors);

        $this->assertSame(
            [$firstWarning, $secondWarning],
            $warnings->results,
        );

        $this->assertSame(
            [$firstError, $secondError],
            $errors->results,
        );

        $this->assertTrue($warnings->hasWarnings());
        $this->assertFalse($warnings->hasErrors());

        $this->assertTrue($errors->hasErrors());
        $this->assertFalse($errors->hasWarnings());

        $this->assertSame($results, $report->results);
        $this->assertCount(6, $report);
    }

    /**
     * Verifies that successive filters operate exclusively on the
     * current report while preserving all previous reports.
     *
     * @param list<DiagnosticResult> $results
     * @param list<DiagnosticResult> $expectedFirst
     * @param list<DiagnosticResult> $expectedSecond
     */
    #[DataProvider('successiveFiltersProvider')]
    public function testAppliesSuccessiveSeverityFilters(
        array $results,
        DiagnosticSeverity $firstSeverity,
        DiagnosticSeverity $secondSeverity,
        array $expectedFirst,
        array $expectedSecond,
    ): void {
        $report = new DiagnosticReport($results);

        $first = $report->filterBySeverity($firstSeverity);
        $second = $first->filterBySeverity($secondSeverity);

        $this->assertNotSame($report, $first);
        $this->assertNotSame($first, $second);
        $this->assertNotSame($report, $second);

        $this->assertSame($results, $report->results);
        $this->assertSame($expectedFirst, $first->results);
        $this->assertSame($expectedSecond, $second->results);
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
     * Provides successive severity filters covering identical
     * severities, different severities and empty reports.
     *
     * @return iterable<string, array{
     *     list<DiagnosticResult>,
     *     DiagnosticSeverity,
     *     DiagnosticSeverity,
     *     list<DiagnosticResult>,
     *     list<DiagnosticResult>
     * }>
     */
    public static function successiveFiltersProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $firstWarning = DiagnosticResultFixture::cacheExpired();
        $secondWarning = DiagnosticResultFixture::cacheOutdated();
        $firstError = DiagnosticResultFixture::serviceUnavailable();
        $secondError = DiagnosticResultFixture::configurationInvalid();

        $results = [
            $success,
            $firstWarning,
            $firstError,
            $info,
            $secondWarning,
            $secondError,
        ];

        yield 'success followed by success' => [
            $results,
            DiagnosticSeverity::Success,
            DiagnosticSeverity::Success,
            [$success],
            [$success],
        ];

        yield 'information followed by information' => [
            $results,
            DiagnosticSeverity::Info,
            DiagnosticSeverity::Info,
            [$info],
            [$info],
        ];

        yield 'warning followed by warning' => [
            $results,
            DiagnosticSeverity::Warning,
            DiagnosticSeverity::Warning,
            [$firstWarning, $secondWarning],
            [$firstWarning, $secondWarning],
        ];

        yield 'error followed by error' => [
            $results,
            DiagnosticSeverity::Error,
            DiagnosticSeverity::Error,
            [$firstError, $secondError],
            [$firstError, $secondError],
        ];

        yield 'warning followed by error' => [
            $results,
            DiagnosticSeverity::Warning,
            DiagnosticSeverity::Error,
            [$firstWarning, $secondWarning],
            [],
        ];

        yield 'error followed by warning' => [
            $results,
            DiagnosticSeverity::Error,
            DiagnosticSeverity::Warning,
            [$firstError, $secondError],
            [],
        ];

        yield 'success followed by information' => [
            $results,
            DiagnosticSeverity::Success,
            DiagnosticSeverity::Info,
            [$success],
            [],
        ];

        yield 'empty report remains empty' => [
            [],
            DiagnosticSeverity::Warning,
            DiagnosticSeverity::Error,
            [],
            [],
        ];

        yield 'unmatched first filter remains empty' => [
            [$success, $info],
            DiagnosticSeverity::Error,
            DiagnosticSeverity::Success,
            [],
            [],
        ];

        yield 'repeated filtering preserves duplicate instances' => [
            [$firstWarning, $success, $firstWarning],
            DiagnosticSeverity::Warning,
            DiagnosticSeverity::Warning,
            [$firstWarning, $firstWarning],
            [$firstWarning, $firstWarning],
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
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $firstWarning = DiagnosticResultFixture::cacheExpired();
        $secondWarning = DiagnosticResultFixture::cacheOutdated();
        $firstError = DiagnosticResultFixture::serviceUnavailable();
        $secondError = DiagnosticResultFixture::configurationInvalid();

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
