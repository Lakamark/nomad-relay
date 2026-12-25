<?php

declare(strict_types=1);

namespace NomadRelay\Diagnostic;

/**
 * Defines the severity levels of diagnostic results.
 *
 * Severity describes the outcome of a diagnostic inspection.
 * Applications and diagnostic tools remain responsible for
 * presentation, logging and execution policies.
 */
enum DiagnosticSeverity: string
{
    /**
     * The inspected component passed the check.
     */
    case Success = 'success';

    /**
     * Provides additional information about the inspected component.
     */
    case Info = 'info';

    /**
     * Indicates a potential issue requiring attention.
     */
    case Warning = 'warning';

    /**
     * Indicates a detected problem requiring correction.
     */
    case Error = 'error';
}
