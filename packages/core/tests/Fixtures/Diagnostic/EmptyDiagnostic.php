<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Simulates a diagnostic with no applicable inspections.
 */
final class EmptyDiagnostic implements DiagnosticInterface
{
    /**
     * Completes the inspection without producing results.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        return [];
    }
}
