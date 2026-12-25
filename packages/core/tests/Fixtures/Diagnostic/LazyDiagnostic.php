<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Simulates a diagnostic performing independent lazy inspections.
 *
 * Tracks the number of inspections actually performed.
 */
final class LazyDiagnostic implements DiagnosticInterface
{
    public private(set) int $inspections = 0;

    /**
     * Performs each inspection only when its result is requested.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        ++$this->inspections;

        yield DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );

        ++$this->inspections;

        yield DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );
    }
}
