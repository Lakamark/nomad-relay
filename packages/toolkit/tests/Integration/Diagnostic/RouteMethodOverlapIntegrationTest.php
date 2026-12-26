<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticIntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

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
    #[DataProvider('overlappingRouteMethodsProvider')]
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
     * Provides representative route registrations with overlapping
     * HTTP methods and equivalent paths.
     *
     * @return iterable<string, array{
     *     string,
     *     list<string>,
     *     string,
     *     list<string>
     * }>
     */
    public static function overlappingRouteMethodsProvider(): iterable
    {
        yield 'identical GET routes' => [
            '/api/weather',
            ['GET'],
            '/api/weather',
            ['GET'],
        ];

        yield 'identical POST routes' => [
            '/api/weather',
            ['POST'],
            '/api/weather',
            ['POST'],
        ];

        yield 'equivalent dynamic parameters' => [
            '/api/weather/{id}',
            ['GET'],
            '/api/weather/{station}',
            ['GET'],
        ];

        yield 'multiple equivalent dynamic parameters' => [
            '/api/weather/{city}/{id}',
            ['GET'],
            '/api/weather/{location}/{station}',
            ['GET'],
        ];

        yield 'GET implicitly accepts HEAD' => [
            '/api/weather',
            ['GET'],
            '/api/weather',
            ['HEAD'],
        ];

        yield 'HEAD conflicts with GET' => [
            '/api/weather',
            ['HEAD'],
            '/api/weather',
            ['GET'],
        ];

        yield 'overlapping HTTP method lists' => [
            '/api/weather',
            ['GET', 'POST'],
            '/api/weather',
            ['POST', 'PUT'],
        ];

        yield 'unrestricted route overlaps explicit method' => [
            '/api/weather',
            [],
            '/api/weather',
            ['DELETE'],
        ];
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
