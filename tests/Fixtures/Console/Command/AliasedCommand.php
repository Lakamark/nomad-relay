<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Console\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Provides a command with an alias for console tests.
 */
#[AsCommand(
    name: 'test:aliased',
    description: 'Displays an aliased test message.',
    aliases: ['test:hello'],
)]
final class AliasedCommand extends Command
{
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $output->writeln('Aliased command!');

        return Command::SUCCESS;
    }
}
