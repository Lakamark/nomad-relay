<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests repeated iteration over diagnostic results.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportIterationTest extends TestCase
{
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
     * Provides diagnostic collections for verifying iteration
     * order, object identity and duplicate preservation.
     *
     * @return iterable<string, array{list<DiagnosticResult>}>
     */
    public static function reportIterationProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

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
}
