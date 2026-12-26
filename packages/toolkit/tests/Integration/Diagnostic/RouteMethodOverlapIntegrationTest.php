<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\RouteMethodOverlapProvider;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticIntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/**
 * Tests HTTP method overlap and preservation of each conflicting route pair.
 */
final class RouteMethodOverlapIntegrationTest extends DiagnosticIntegrationTestCase
{
    /**
     * Verifies that overlapping HTTP methods on equivalent paths
     * produce a single standardized error diagnostic.
     *
     * @param list<string> $firstMethods
     * @param list<string> $secondMethods
     */
    #[DataProviderExternal(
        RouteMethodOverlapProvider::class,
        'overlappingRouteMethodsProvider',
    )]
    public function testReportsOverlappingRouteMethods(
        string $firstPath,
        array $firstMethods,
        string $secondPath,
        array $secondMethods,
    ): void {
        $runtime = $this->bootRuntime([
            $this->createRoute('weather.first', $firstPath, $firstMethods),
            $this->createRoute('weather.second', $secondPath, $secondMethods),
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
            'route.method_overlap',
            $result->code,
        );

        $this->assertSame(
            'Overlapping route methods detected.',
            $result->message,
        );
    }

    /**
     * Verifies that the runner preserves every conflicting route
     * pair without deduplicating results sharing the same error code.
     */
    public function testPreservesAllConflictingRoutePairs(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute('weather.index', '/api/weather', ['GET']),
            $this->createRoute('weather.forecast', '/api/weather', ['GET']),
            $this->createRoute('weather.current', '/api/weather', ['GET']),
        ]);

        $report = $this->runRouteDiagnostic($runtime);

        $this->assertCount(3, $report);
        $this->assertTrue($report->hasErrors());
        $this->assertFalse($report->hasWarnings());

        foreach ($report as $result) {
            $this->assertSame(
                DiagnosticSeverity::Error,
                $result->severity,
            );

            $this->assertSame(
                'route.method_overlap',
                $result->code,
            );

            $this->assertSame(
                'Overlapping route methods detected.',
                $result->message,
            );
        }

        [$first, $second, $third] = $report->results;

        $this->assertNotSame($first, $second);
        $this->assertNotSame($first, $third);
        $this->assertNotSame($second, $third);
    }
}
