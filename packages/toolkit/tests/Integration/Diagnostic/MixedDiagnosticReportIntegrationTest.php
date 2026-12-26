<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticIntegrationTestCase;

/**
 * Tests severity filtering across Core and custom diagnostic results.
 */
final class MixedDiagnosticReportIntegrationTest extends DiagnosticIntegrationTestCase
{
    /**
     * Verifies that filtering a mixed diagnostic report preserves
     * errors from both Core and custom diagnostics in execution order.
     */
    public function testFiltersErrorsFromMixedDiagnosticReport(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute('weather.index', '/api/weather', ['GET']),
            $this->createRoute('weather.forecast', '/api/weather', ['GET']),
        ]);

        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

        $first = FakeDiagnostic::withResults($success, $info);
        $routing = new RouteConflictDiagnostic($runtime->router);
        $second = FakeDiagnostic::withResults($warning, $error);
        $silent = FakeDiagnostic::empty();

        $runner = new DiagnosticRunner();

        $report = $runner->run([
            $first,
            $routing,
            $second,
            $silent,
        ]);

        $this->assertCount(5, $report);
        $this->assertTrue($report->hasErrors());
        $this->assertTrue($report->hasWarnings());

        $routeError = $report->results[2];

        $this->assertSame(
            DiagnosticSeverity::Error,
            $routeError->severity,
        );

        $this->assertSame(
            'route.method_overlap',
            $routeError->code,
        );

        $errors = $report->filterBySeverity(DiagnosticSeverity::Error);

        $this->assertNotSame($report, $errors);
        $this->assertCount(2, $errors);

        $this->assertTrue($errors->hasErrors());
        $this->assertFalse($errors->hasWarnings());

        $this->assertFalse(
            $errors->hasSeverity(DiagnosticSeverity::Success),
        );

        $this->assertFalse(
            $errors->hasSeverity(DiagnosticSeverity::Info),
        );

        $this->assertSame(
            [$routeError, $error],
            $errors->results,
        );

        $this->assertSame(
            [$success, $info, $routeError, $warning, $error],
            $report->results,
        );

        $this->assertSame(1, $first->inspectionCount());
        $this->assertSame(1, $second->inspectionCount());
        $this->assertSame(1, $silent->inspectionCount());
    }
}
