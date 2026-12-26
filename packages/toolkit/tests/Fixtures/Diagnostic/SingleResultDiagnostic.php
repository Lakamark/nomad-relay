<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Provides a single predefined diagnostic result.
 */
final readonly class SingleResultDiagnostic implements DiagnosticInterface
{
    /**
     * Receives the diagnostic result to report.
     */
    public function __construct(
        private DiagnosticResult $result,
    ) {
    }

    /**
     * Returns the predefined diagnostic result.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        return [$this->result];
    }
}
