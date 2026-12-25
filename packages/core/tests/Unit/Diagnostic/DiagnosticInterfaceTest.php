<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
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
        $diagnostic = new class implements DiagnosticInterface {
            /**
             * Provides no results when inspection is not applicable.
             *
             * @return iterable<DiagnosticResult>
             */
            public function inspect(): iterable
            {
                return [];
            }
        };

        $results = $this->inspectDiagnostic($diagnostic);

        $this->assertSame([], $results);
    }

    /**
     * Verifies that a generator-based diagnostic can defer
     * expensive inspections until their results are requested.
     */
    public function testSupportsLazyDiagnosticInspection(): void
    {
        $diagnostic = new class implements DiagnosticInterface {
            public int $inspections = 0;

            /**
             * Simulates two independent diagnostic inspections.
             *
             * @return iterable<DiagnosticResult>
             */
            public function inspect(): iterable
            {
                ++$this->inspections;

                yield DiagnosticResult::success(
                    code: 'weather.configuration.valid',
                    message: 'Weather configuration is valid.',
                );

                ++$this->inspections;

                yield DiagnosticResult::warning(
                    code: 'weather.cache.expired',
                    message: 'Weather cache has expired.',
                );
            }
        };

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
