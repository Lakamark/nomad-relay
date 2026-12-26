<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\RouteMethodOverlapProvider;
use NomadRelay\Toolkit\Tests\Support\ConsoleTools;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticIntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Tests the diagnostic console command with the Core route
 * conflict diagnostic and a booted application runtime.
 */
final class DiagnosticRunRouteConflictIntegrationTest extends DiagnosticIntegrationTestCase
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
     * Verifies that Core and community diagnostics preserve their
     * execution order, severity levels and duplicate results while
     * contributing to the global command exit code.
     */
    public function testDisplaysMixedCoreAndCommunityDiagnostics(): void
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

        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();

        $first = FakeDiagnostic::withResults($success, $info);
        $silent = FakeDiagnostic::empty();
        $last = FakeDiagnostic::withResults($warning, $success);

        $result = $this->runDiagnosticCommand([
            $first,
            $silent,
            new RouteConflictDiagnostic($runtime->router),
            $last,
        ]);

        $output = $result['output'];

        $this->assertSame(
            Command::FAILURE,
            $result['statusCode'],
        );

        $this->assertSame(1, $first->inspectionCount());
        $this->assertSame(1, $silent->inspectionCount());
        $this->assertSame(1, $last->inspectionCount());

        $this->assertSame(2, substr_count($output, 'SUCCESS'));
        $this->assertSame(1, substr_count($output, 'INFO'));
        $this->assertSame(1, substr_count($output, 'WARNING'));
        $this->assertSame(2, substr_count($output, 'ERROR'));

        $this->assertSame(
            2,
            substr_count($output, $success->code),
        );

        $this->assertSame(
            1,
            substr_count($output, 'route.duplicate_name'),
        );

        $this->assertSame(
            1,
            substr_count($output, 'route.method_overlap'),
        );

        $this->assertStringNotContainsString(
            'No diagnostics registered.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        preg_match_all(
            '/^\h*(SUCCESS|INFO|WARNING|ERROR)\h+(\S+)\h+/m',
            $output,
            $matches,
            PREG_SET_ORDER,
        );

        $actualRows = [];

        foreach ($matches as $match) {
            $actualRows[] = [
                $match[1],
                $match[2],
            ];
        }

        $this->assertSame(
            [
                ['SUCCESS', $success->code],
                ['INFO', $info->code],
                ['ERROR', 'route.duplicate_name'],
                ['ERROR', 'route.method_overlap'],
                ['WARNING', $warning->code],
                ['SUCCESS', $success->code],
            ],
            $actualRows,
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

    /**
     * Verifies that route conflict diagnostics never disclose
     * sensitive route names or paths, even in debug mode.
     */
    #[DataProvider('routeDiagnosticVerbosityProvider')]
    public function testProtectsSensitiveRouteInformation(
        ?string $verbosityOption,
        int $expectedVerbosity,
    ): void {
        $routeName = 'internal.administration.credentials';
        $routePath = '/private/administration/credentials/{secretToken}';

        $runtime = $this->bootRuntime([
            $this->createRoute(
                $routeName,
                $routePath,
                ['GET'],
            ),
            $this->createRoute(
                $routeName,
                $routePath,
                ['GET'],
            ),
        ]);

        $result = $this->runRouteDiagnosticCommand(
            $runtime,
            $verbosityOption,
        );

        $output = $result['output'];

        $this->assertSame(
            $expectedVerbosity,
            $result['verbosity'],
        );

        $this->assertSame(
            Command::FAILURE,
            $result['statusCode'],
        );

        $this->assertStringContainsString(
            'route.duplicate_name',
            $output,
        );

        $this->assertStringContainsString(
            'route.method_overlap',
            $output,
        );

        $this->assertStringContainsString(
            'Duplicate route name detected.',
            $output,
        );

        $this->assertStringContainsString(
            'Overlapping route methods detected.',
            $output,
        );

        $this->assertStringNotContainsString(
            $routeName,
            $output,
        );

        $this->assertStringNotContainsString(
            $routePath,
            $output,
        );

        $this->assertStringNotContainsString(
            'internal.administration',
            $output,
        );

        $this->assertStringNotContainsString(
            '/private/',
            $output,
        );

        $this->assertStringNotContainsString(
            'credentials',
            $output,
        );

        $this->assertStringNotContainsString(
            'secretToken',
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );
    }

    /**
     * Provides console verbosity options and their expected
     * effective Symfony Console verbosity levels.
     *
     * @return iterable<string, array{string|null, int}>
     */
    public static function routeDiagnosticVerbosityProvider(): iterable
    {
        yield 'normal verbosity' => [
            null,
            OutputInterface::VERBOSITY_NORMAL,
        ];

        yield 'verbose mode' => [
            '-v',
            OutputInterface::VERBOSITY_VERBOSE,
        ];

        yield 'very verbose mode' => [
            '-vv',
            OutputInterface::VERBOSITY_VERY_VERBOSE,
        ];

        yield 'debug mode' => [
            '-vvv',
            OutputInterface::VERBOSITY_DEBUG,
        ];
    }

    /**
     * Executes the Core route diagnostic against the router
     * belonging to the supplied application runtime.
     *
     * @return array{statusCode: int, output: string, verbosity: int}
     */
    private function runRouteDiagnosticCommand(
        ApplicationRuntime $runtime,
        ?string $verbosityOption = null,
    ): array {
        return $this->runDiagnosticCommand(
            [
                new RouteConflictDiagnostic($runtime->router),
            ],
            $verbosityOption,
        );
    }

    /**
     * Executes the supplied diagnostics through Symfony Console
     * and returns the resulting command status and output.
     *
     * @param iterable<DiagnosticInterface> $diagnostics
     *
     * @return array{statusCode: int, output: string, verbosity: int}
     */
    private function runDiagnosticCommand(
        iterable $diagnostics,
        ?string $verbosityOption = null,
    ): array {
        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: $diagnostics,
        );

        $application = new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: 'test',
            commands: [$command],
        );

        $tester = new ConsoleTools()
            ->createApplicationTester($application);

        $input = [
            'command' => 'diagnostic:run',
        ];

        if ($verbosityOption !== null) {
            $input[$verbosityOption] = true;
        }

        $statusCode = $tester->run($input);

        return [
            'statusCode' => $statusCode,
            'output' => $tester->getDisplay(),
            'verbosity' => $tester->getOutput()->getVerbosity(),
        ];
    }
}
