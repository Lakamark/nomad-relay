<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;

/**
 * Executes application diagnostics and collects their results.
 */
final class DiagnosticRunner
{
    /**
     * Executes the supplied diagnostics and collects their results
     * in execution order.
     *
     * @param iterable<DiagnosticInterface> $diagnostics Diagnostics to execute.
     */
    public function run(iterable $diagnostics): DiagnosticReport
    {
        $results = [];

        foreach ($diagnostics as $diagnostic) {
            foreach ($diagnostic->inspect() as $result) {
                $results[] = $result;
            }
        }

        return new DiagnosticReport($results);
    }
}
