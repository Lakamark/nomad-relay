<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Tests\Fixtures\Diagnostic\EmptyDiagnostic;
use NomadRelay\Tests\Fixtures\Diagnostic\LazyDiagnostic;
use NomadRelay\Tests\Fixtures\Diagnostic\WeatherDiagnostic;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use PHPUnit\Framework\TestCase;

/**
 * Tests the diagnostic contract through Community implementations.
 */
final class DiagnosticInterfaceTest extends TestCase
{
    /**
     * Verifies that a Community diagnostic can provide multiple
     * results with independent severity levels.
     */
    public function testProvidesMultipleDiagnosticResults(): void
    {
        $results = $this->inspectDiagnostic(
            new WeatherDiagnostic(
                new WeatherService('Montréal'),
            ),
        );

        $this->assertCount(2, $results);

        $this->assertSame(
            DiagnosticSeverity::Success,
            $results[0]->severity,
        );

        $this->assertSame(
            'weather.configuration.valid',
            $results[0]->code,
        );

        $this->assertSame(
            DiagnosticSeverity::Warning,
            $results[1]->severity,
        );

        $this->assertSame(
            'weather.cache.expired',
            $results[1]->code,
        );
    }

    /**
     * Collects results through the public diagnostic contract.
     *
     * @return list<DiagnosticResult>
     */
    private function inspectDiagnostic(
        DiagnosticInterface $diagnostic,
    ): array {
        $results = [];

        foreach ($diagnostic->inspect() as $result) {
            $results[] = $result;
        }

        return $results;
    }

    /**
     * Verifies that a diagnostic may complete without
     * producing any results.
     */
    public function testAllowsEmptyDiagnosticResults(): void
    {
        $results = $this->inspectDiagnostic(
            new EmptyDiagnostic(),
        );

        $this->assertSame([], $results);
    }

    /**
     * Verifies that inspections are performed lazily
     * when diagnostic results are requested.
     */
    public function testSupportsLazyDiagnosticInspection(): void
    {
        $diagnostic = new LazyDiagnostic();

        $results = $diagnostic->inspect();

        $this->assertSame(0, $diagnostic->inspections);

        foreach ($results as $result) {
            $this->assertSame(
                'weather.configuration.valid',
                $result->code,
            );

            break;
        }

        $this->assertSame(1, $diagnostic->inspections);
    }
}
