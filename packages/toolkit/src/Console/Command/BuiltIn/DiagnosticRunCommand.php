<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console\Command\BuiltIn;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Toolkit\Console\Formatter\DiagnosticMessageFormatter;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

/**
 * Executes application diagnostics and displays their results.
 */
#[AsCommand(
    name: 'diagnostic:run',
    description: 'Runs application diagnostics.',
)]
final class DiagnosticRunCommand extends Command
{
    /**
     * Creates the diagnostic execution command.
     *
     * @param DiagnosticRunner $runner Diagnostic execution service.
     * @param iterable<DiagnosticInterface> $diagnostics Registered diagnostics.
     * @param DiagnosticMessageFormatter $formatter Console message formatter.
     */
    public function __construct(
        private readonly DiagnosticRunner $runner,
        private readonly iterable $diagnostics,
        private readonly DiagnosticMessageFormatter $formatter = new DiagnosticMessageFormatter(),
    ) {
        parent::__construct();
    }

    /**
     * Executes the registered application diagnostics.
     *
     * Inspection failures interrupt execution and produce a generic
     * error message without exposing internal exception details
     * or displaying an incomplete diagnostic report.
     */
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $hasDiagnostics = false;

        try {
            $report = $this->runner->run(
                $this->registeredDiagnostics($hasDiagnostics),
            );
        } catch (Throwable) {
            $io->error('Diagnostic execution failed.');

            return Command::FAILURE;
        }

        if (!$hasDiagnostics) {
            $io->note('No diagnostics registered.');

            return Command::SUCCESS;
        }

        if ($report->isEmpty()) {
            $io->note('No diagnostic results.');

            return Command::SUCCESS;
        }

        $this->renderReport($io, $report);

        return $report->hasErrors()
            ? Command::FAILURE
            : Command::SUCCESS;
    }

    /**
     * Yields registered diagnostics while tracking their presence
     * without consuming the collection more than once.
     *
     * @param bool $hasDiagnostics Whether a diagnostic was encountered.
     *
     * @return iterable<DiagnosticInterface>
     */
    private function registeredDiagnostics(bool &$hasDiagnostics): iterable
    {
        foreach ($this->diagnostics as $diagnostic) {
            $hasDiagnostics = true;

            yield $diagnostic;
        }
    }

    /**
     * Displays diagnostic results in their original execution order.
     *
     * Diagnostic messages are formatted before being passed
     * to Symfony Console.
     */
    private function renderReport(
        SymfonyStyle $io,
        DiagnosticReport $report,
    ): void {
        $rows = [];

        foreach ($report as $result) {
            $rows[] = [
                strtoupper($result->severity->value),
                $result->code,
                $this->formatter->format($result->message),
            ];
        }

        $io->table(
            ['Severity', 'Code', 'Message'],
            $rows,
        );
    }
}
