<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\RouteMethodOverlapProvider;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticCommandIntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Symfony\Component\Console\Command\Command;

/**
 * Tests console output and exit codes for valid and conflicting routes.
 */
final class DiagnosticRunRouteConflictIntegrationTest extends DiagnosticCommandIntegrationTestCase
{
    /**
     * Verifies that an application containing valid routes
     * produces a successful console diagnostic report.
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

        $result = $this->runRouteDiagnosticCommand($runtime);

        $output = $result['output'];

        $this->assertSame(
            Command::SUCCESS,
            $result['statusCode'],
        );

        $this->assertStringContainsString(
            'SUCCESS',
            $output,
        );

        $this->assertStringContainsString(
            'route.conflicts.none',
            $output,
        );

        $this->assertStringContainsString(
            'No route conflicts detected.',
            $output,
        );

        $this->assertStringNotContainsString(
            'route.duplicate_name',
            $output,
        );

        $this->assertStringNotContainsString(
            'route.method_overlap',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );
    }

    /**
     * Verifies that duplicate route names produce a failure exit
     * code and an explicit diagnostic error without triggering
     * an HTTP method overlap.
     */
    public function testReportsDuplicateRouteNames(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute(
                'weather.show',
                '/api/weather/current',
                ['GET'],
            ),
            $this->createRoute(
                'weather.show',
                '/api/weather/forecast',
                ['GET'],
            ),
        ]);

        $result = $this->runRouteDiagnosticCommand($runtime);

        $output = $result['output'];

        $this->assertSame(
            Command::FAILURE,
            $result['statusCode'],
        );

        $this->assertStringContainsString(
            'ERROR',
            $output,
        );

        $this->assertStringContainsString(
            'route.duplicate_name',
            $output,
        );

        $this->assertStringContainsString(
            'Duplicate route name detected.',
            $output,
        );

        $this->assertSame(
            1,
            substr_count($output, 'route.duplicate_name'),
        );

        $this->assertStringNotContainsString(
            'route.method_overlap',
            $output,
        );

        $this->assertStringNotContainsString(
            'route.conflicts.none',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );
    }

    /**
     * Verifies that every conflicting route pair produces a separate
     * console diagnostic entry without deduplicating identical codes
     * or messages.
     */
    public function testPreservesAllConflictingRoutePairs(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute(
                'weather.index',
                '/api/weather',
                ['GET'],
            ),
            $this->createRoute(
                'weather.forecast',
                '/api/weather',
                ['GET'],
            ),
            $this->createRoute(
                'weather.current',
                '/api/weather',
                ['GET'],
            ),
        ]);

        $result = $this->runRouteDiagnosticCommand($runtime);

        $output = $result['output'];

        $this->assertSame(
            Command::FAILURE,
            $result['statusCode'],
        );

        $this->assertSame(
            3,
            substr_count($output, 'ERROR'),
        );

        $this->assertSame(
            3,
            substr_count($output, 'route.method_overlap'),
        );

        $this->assertSame(
            3,
            substr_count($output, 'Overlapping route methods detected.'),
        );

        $this->assertStringNotContainsString(
            'route.duplicate_name',
            $output,
        );

        $this->assertStringNotContainsString(
            'route.conflicts.none',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );
    }

    /**
     * Verifies that overlapping HTTP methods produce a single
     * diagnostic error and a failure exit code through Symfony Console.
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
            $this->createRoute(
                'weather.first',
                $firstPath,
                $firstMethods,
            ),
            $this->createRoute(
                'weather.second',
                $secondPath,
                $secondMethods,
            ),
        ]);

        $result = $this->runRouteDiagnosticCommand($runtime);

        $output = $result['output'];

        $this->assertSame(
            Command::FAILURE,
            $result['statusCode'],
        );

        $this->assertStringContainsString(
            'ERROR',
            $output,
        );

        $this->assertStringContainsString(
            'route.method_overlap',
            $output,
        );

        $this->assertStringContainsString(
            'Overlapping route methods detected.',
            $output,
        );

        $this->assertSame(
            1,
            substr_count($output, 'route.method_overlap'),
        );

        $this->assertStringNotContainsString(
            'route.duplicate_name',
            $output,
        );

        $this->assertStringNotContainsString(
            'route.conflicts.none',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );
    }

    /**
     * Verifies that simultaneous duplicate name and HTTP method
     * conflicts are both displayed in their original detection order.
     */
    public function testReportsSimultaneousRouteConflicts(): void
    {
        $runtime = $this->bootRuntime([
            $this->createRoute(
                'weather.show',
                '/api/weather',
                ['GET'],
            ),
            $this->createRoute(
                'weather.show',
                '/api/weather',
                ['GET'],
            ),
        ]);

        $result = $this->runRouteDiagnosticCommand($runtime);

        $output = $result['output'];

        $this->assertSame(
            Command::FAILURE,
            $result['statusCode'],
        );

        $this->assertSame(
            2,
            substr_count($output, 'ERROR'),
        );

        $this->assertSame(
            1,
            substr_count($output, 'route.duplicate_name'),
        );

        $this->assertSame(
            1,
            substr_count($output, 'route.method_overlap'),
        );

        $this->assertStringContainsString(
            'Duplicate route name detected.',
            $output,
        );

        $this->assertStringContainsString(
            'Overlapping route methods detected.',
            $output,
        );

        $duplicateNamePosition = strpos(
            $output,
            'route.duplicate_name',
        );

        $methodOverlapPosition = strpos(
            $output,
            'route.method_overlap',
        );

        $this->assertNotFalse($duplicateNamePosition);
        $this->assertNotFalse($methodOverlapPosition);

        $this->assertLessThan(
            $methodOverlapPosition,
            $duplicateNamePosition,
        );

        $this->assertStringNotContainsString(
            'route.conflicts.none',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );
    }
}
