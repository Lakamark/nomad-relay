<?php

declare(strict_types=1);

namespace App\Command;

use App\Services\GreetingService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:greet',
    description: 'Displays a personalized greeting.',
)]
final class GreetingCommand extends Command
{
    public function __construct(
        private readonly GreetingService $greeting,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'name',
            InputArgument::REQUIRED,
            'The name of the person to greet.',
        );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $output->writeln(
            $this->greeting->greet($input->getArgument('name')),
        );

        return Command::SUCCESS;
    }
}