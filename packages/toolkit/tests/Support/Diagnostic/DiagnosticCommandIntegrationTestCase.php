<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support\Diagnostic;

use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Tests\Support\ConsoleTools;

/**
 * Runs diagnostics through Symfony Console using the Core console factory.
 */
abstract class DiagnosticCommandIntegrationTestCase extends DiagnosticIntegrationTestCase
{
    /**
     * Executes the Core route diagnostic against the router
     * belonging to the supplied application runtime.
     *
     * @return array{statusCode: int, output: string, verbosity: int}
     */
    protected function runRouteDiagnosticCommand(
        ApplicationRuntime $runtime,
        ?string $verbosityOption = null,
    ): array {
        return $this->runDiagnosticCommand(
            [
                new RouteConflictDiagnostic($runtime->router),
            ],
            $verbosityOption,
        );
    }

    /**
     * Executes the supplied diagnostics through Symfony Console
     * and returns the resulting command status and output.
     *
     * @param iterable<DiagnosticInterface> $diagnostics
     *
     * @return array{statusCode: int, output: string, verbosity: int}
     */
    protected function runDiagnosticCommand(
        iterable $diagnostics,
        ?string $verbosityOption = null,
    ): array {
        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: $diagnostics,
        );

        $application = new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: 'test',
            commands: [$command],
        );

        $tester = new ConsoleTools()
            ->createApplicationTester($application);

        $input = [
            'command' => 'diagnostic:run',
        ];

        if ($verbosityOption !== null) {
            $input[$verbosityOption] = true;
        }

        $statusCode = $tester->run($input);

        return [
            'statusCode' => $statusCode,
            'output' => $tester->getDisplay(),
            'verbosity' => $tester->getOutput()->getVerbosity(),
        ];
    }
}
