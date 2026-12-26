<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticIntegrationTestCase;

/**
 * Tests conflict-free routers, duplicate names and simultaneous route conflicts.
 */
final class RouteConflictDiagnosticIntegrationTest extends DiagnosticIntegrationTestCase
{
    /**
     * Verifies that an application without registered routes
     * produces an explicit successful diagnostic result.
     */
    public function testReportsSuccessForEmptyRouter(): void
    {
        $runtime = $this->bootRuntime();

        $report = $this->runRouteDiagnostic($runtime);

        $this->assertCount(1, $report);
        $this->assertFalse($report->isEmpty());
        $this->assertFalse($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        $result = $report->results[0];

        $this->assertSame(
            DiagnosticSeverity::Success,
            $result->severity,
        );

        $this->assertSame(
            'route.conflicts.none',
            $result->code,
        );

        $this->assertSame(
            'No route conflicts detected.',
            $result->message,
        );
    }

    /**
     * Verifies that an application containing multiple valid routes
     * produces a successful diagnostic report.
     */
    public function testReportsSuccessForValidApplicationRoutes(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute('weather.index', '/api/weather', ['GET']),
            $this->createRoute('weather.create', '/api/weather', ['POST']),
            $this->createRoute('weather.show', '/api/weather/{id}', ['GET']),
            $this->createRoute('weather.update', '/api/weather/{id}', ['PUT']),
            $this->createRoute('weather.delete', '/api/weather/{id}', ['DELETE']),
        ]);

        $report = $this->runRouteDiagnostic($runtime);

        $this->assertCount(1, $report);
        $this->assertFalse($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        $this->assertTrue(
            $report->hasSeverity(DiagnosticSeverity::Success),
        );

        $result = $report->results[0];

        $this->assertSame(
            'route.conflicts.none',
            $result->code,
        );

        $this->assertSame(
            'No route conflicts detected.',
            $result->message,
        );
    }

    /**
     * Verifies that duplicate route names produce a single error
     * diagnostic even when the registered paths differ.
     */
    public function testReportsDuplicateRouteNames(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute('weather.index', '/api/weather', ['GET']),
            $this->createRoute('weather.index', '/api/forecast', ['GET']),
        ]);

        $report = $this->runRouteDiagnostic($runtime);

        $this->assertCount(1, $report);
        $this->assertFalse($report->isEmpty());
        $this->assertTrue($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        $result = $report->results[0];

        $this->assertSame(
            DiagnosticSeverity::Error,
            $result->severity,
        );

        $this->assertSame(
            'route.duplicate_name',
            $result->code,
        );

        $this->assertSame(
            'Duplicate route name detected.',
            $result->message,
        );
    }

    /**
     * Verifies that the runner preserves both conflicts detected
     * on the same route pair in their original reporting order.
     */
    public function testPreservesMultipleConflictsForSameRoutePair(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute('weather.index', '/api/weather', ['GET']),
            $this->createRoute('weather.index', '/api/weather', ['GET']),
        ]);

        $report = $this->runRouteDiagnostic($runtime);

        $this->assertCount(2, $report);
        $this->assertFalse($report->isEmpty());
        $this->assertTrue($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        [$first, $second] = $report->results;

        $this->assertNotSame($first, $second);

        $this->assertSame(
            DiagnosticSeverity::Error,
            $first->severity,
        );

        $this->assertSame(
            'route.duplicate_name',
            $first->code,
        );

        $this->assertSame(
            'Duplicate route name detected.',
            $first->message,
        );

        $this->assertSame(
            DiagnosticSeverity::Error,
            $second->severity,
        );

        $this->assertSame(
            'route.method_overlap',
            $second->code,
        );

        $this->assertSame(
            'Overlapping route methods detected.',
            $second->message,
        );
    }
}
