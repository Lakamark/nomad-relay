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
