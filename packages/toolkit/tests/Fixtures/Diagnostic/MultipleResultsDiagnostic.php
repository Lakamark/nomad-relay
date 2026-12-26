<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Provides multiple predefined diagnostic results.
 */
final readonly class MultipleResultsDiagnostic implements DiagnosticInterface
{
    /**
     * Receives the diagnostic results to report.
     *
     * @param list<DiagnosticResult> $results
     */
    public function __construct(
        private array $results,
    ) {
    }

    /**
     * Returns the predefined results in their original order.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        return $this->results;
    }
}
