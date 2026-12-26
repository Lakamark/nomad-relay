<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Records diagnostic execution order and returns predefined results.
 */
final class RecordingDiagnostic implements DiagnosticInterface
{
    /**
     * Receives the diagnostic identifier, shared execution log
     * and predefined results.
     *
     * @param list<string> $executionLog
     * @param list<DiagnosticResult> $results
     */
    public function __construct(
        private readonly string $identifier,
        private array &$executionLog,
        private readonly array $results,
    ) {
    }

    /**
     * Records the inspection and returns its results.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        $this->executionLog[] = $this->identifier;

        return $this->results;
    }
}
