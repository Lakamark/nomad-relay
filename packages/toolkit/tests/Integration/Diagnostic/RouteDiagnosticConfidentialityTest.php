<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Tests\Support\Diagnostic\DiagnosticIntegrationTestCase;

/**
 * Checks that route diagnostics keep internal registration details private.
 */
final class RouteDiagnosticConfidentialityTest extends DiagnosticIntegrationTestCase
{
    /**
     * Verifies that standardized diagnostic results do not expose
     * internal route names, paths or sensitive identifiers.
     */
    public function testDoesNotExposeSensitiveRouteInformation(): void
    {
        $routeName = 'internal.administration.credentials.export';
        $routePath = '/private/administration/credentials/{secretToken}';

        $runtime = $this->bootRuntime([
            $this->createRoute($routeName, $routePath, ['GET']),
            $this->createRoute($routeName, $routePath, ['GET']),
        ]);

        $report = $this->runRouteDiagnostic($runtime);

        $this->assertCount(2, $report);
        $this->assertTrue($report->hasErrors());

        $sensitiveValues = [
            $routeName,
            $routePath,
            'internal',
            'administration',
            'credentials',
            'export',
            'private',
            'secretToken',
        ];

        foreach ($report as $result) {
            $this->assertSame(
                DiagnosticSeverity::Error,
                $result->severity,
            );

            $this->assertDiagnosticResultIsConfidential(
                $result,
                $sensitiveValues,
            );
        }
    }

    /**
     * Verifies that a diagnostic result exposes only its expected
     * public fields and contains no sensitive route information.
     *
     * @param list<string> $sensitiveValues
     */
    private function assertDiagnosticResultIsConfidential(
        DiagnosticResult $result,
        array $sensitiveValues,
    ): void {
        $this->assertEqualsCanonicalizing(
            ['severity', 'code', 'message'],
            array_keys(get_object_vars($result)),
        );

        foreach ($sensitiveValues as $sensitiveValue) {
            $this->assertStringNotContainsStringIgnoringCase(
                $sensitiveValue,
                $result->message,
            );

            $this->assertStringNotContainsStringIgnoringCase(
                $sensitiveValue,
                $result->code,
            );
        }
    }
}
