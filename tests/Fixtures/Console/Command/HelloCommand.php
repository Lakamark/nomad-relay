<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Console\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Provides a simple executable command for console tests.
 */
#[AsCommand(
    name: 'test:hello',
    description: 'Displays a test message.',
)]
final class HelloCommand extends Command
{
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $output->writeln('Hello NomadRelay!');

        return Command::SUCCESS;
    }
}
