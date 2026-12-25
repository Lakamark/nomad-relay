<?php

declare(strict_types=1);

namespace NomadRelay\Contracts\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Defines the contract for diagnostic inspections.
 *
 * Implementations may inspect application components, configuration,
 * services or external dependencies.
 *
 * An inspection may provide zero, one or multiple diagnostic results.
 * Results may be produced lazily through generators.
 *
 * Result aggregation, presentation and access control remain
 * the responsibility of the consuming application.
 */
interface DiagnosticInterface
{
    /**
     * Inspects the component and provides diagnostic results.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable;
}
