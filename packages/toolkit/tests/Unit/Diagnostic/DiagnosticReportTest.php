<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Tests diagnostic report immutability, emptiness and result counts.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportTest extends TestCase
{
    /**
     * Verifies that modifying an external PHP reference after
     * construction cannot alter the original diagnostic report.
     */
    public function testDetachesExternalResultReferences(): void
    {
        $original = DiagnosticResultFixture::configurationValid();
        $replacement = DiagnosticResultFixture::serviceUnavailable();

        $external = $original;

        $report = new DiagnosticReport([&$external]);

        $external = $replacement;

        $this->assertSame([$original], $report->results);
        $this->assertSame($original, $report->results[0]);
        $this->assertNotSame($replacement, $report->results[0]);
        $this->assertFalse($report->hasErrors());
        $this->assertCount(1, $report);
    }

    /**
     * Verifies that report properties cannot be reassigned
     * and that the report cannot be extended.
     */
    public function testReportIsFinalAndReadonly(): void
    {
        $reflection = new ReflectionClass(DiagnosticReport::class);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isReadOnly());
    }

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
     * Provides empty and populated diagnostic reports
     * covering every supported severity.
     *
     * @return iterable<string, array{list<DiagnosticResult>, bool}>
     */
    public static function reportEmptinessProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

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
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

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
}
