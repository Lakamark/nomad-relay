<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Represents an immutable collection of diagnostic results.
 */
final readonly class DiagnosticReport
{
    /**
     * Creates a report containing the collected diagnostic results.
     *
     * @param list<DiagnosticResult> $results Collected diagnostic results.
     */
    public function __construct(
        public array $results,
    ) {
    }
}
