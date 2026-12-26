<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Console\Command\BuiltIn;

use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticCommandIntegrationTestCase;
use Symfony\Component\Console\Command\Command;

/**
 * Tests console reports combining Core and community diagnostics.
 */
final class DiagnosticRunMixedReportIntegrationTest extends DiagnosticCommandIntegrationTestCase
{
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
}
