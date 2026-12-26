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
 * Tests severity checks in diagnostic reports.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportSeverityTest extends TestCase
{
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
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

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
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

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
}
