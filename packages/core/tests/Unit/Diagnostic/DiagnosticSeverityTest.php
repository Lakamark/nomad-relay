<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticSeverity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests the public severity levels used by diagnostic results.
 */
#[CoversClass(DiagnosticSeverity::class)]
final class DiagnosticSeverityTest extends TestCase
{
    /**
     * Verifies the stable string representation of each
     * supported diagnostic severity.
     */
    public function testProvidesDiagnosticSeverityValues(): void
    {
        $this->assertSame(
            'success',
            DiagnosticSeverity::Success->value,
        );

        $this->assertSame(
            'info',
            DiagnosticSeverity::Info->value,
        );

        $this->assertSame(
            'warning',
            DiagnosticSeverity::Warning->value,
        );

        $this->assertSame(
            'error',
            DiagnosticSeverity::Error->value,
        );
    }
}
