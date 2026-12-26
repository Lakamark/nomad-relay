<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Diagnostic;

use Generator;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Provides diagnostic results through a single-pass generator.
 */
final readonly class GeneratorDiagnostic implements DiagnosticInterface
{
    /**
     * Receives the single-pass generator of diagnostic results.
     *
     * @param Generator<int, DiagnosticResult, mixed, void> $results
     */
    public function __construct(
        private Generator $results,
    ) {
    }

    /**
     * Returns the original generator without recreating it.
     *
     * @return Generator<int, DiagnosticResult, mixed, void>
     */
    public function inspect(): Generator
    {
        return $this->results;
    }
}
