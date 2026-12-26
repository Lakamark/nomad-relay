<?php

declare(strict_types=1);

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;

// This fixture runs from the consumer root in a separate PHP process.
require __DIR__ . '/vendor/autoload.php';

/**
 * Provide a successful application diagnostic through the public Core contract.
 */
final class ConsumerDiagnostic implements DiagnosticInterface
{
    /**
     * Report that the consumer is ready.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        yield DiagnosticResult::success('consumer.ready', 'External application is operational.');
    }
}

$runner = new DiagnosticRunner();
$report = $runner->run([new ConsumerDiagnostic()]);

echo json_encode([
    'phpunitAvailable' => class_exists(\PHPUnit\Framework\TestCase::class),
    'count' => count($report),
    'code' => $report->results[0]->code ?? null,
    'success' => $report->hasSeverity(DiagnosticSeverity::Success),
    'hasErrors' => $report->hasErrors(),
], JSON_THROW_ON_ERROR), PHP_EOL;
