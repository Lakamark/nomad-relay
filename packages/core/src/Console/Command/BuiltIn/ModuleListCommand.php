<?php

declare(strict_types=1);

namespace NomadRelay\Console\Command\BuiltIn;

use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Modules\ModuleRegistryView;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Lists registered modules and their activation state.
 */
#[AsCommand(
    name: 'module:list',
    description: 'Lists registered modules.',
)]
final class ModuleListCommand extends Command
{
    /**
     * Creates the built-in module listing command.
     *
     * Accepts either an application module registry or its
     * read-only view for module inspection.
     *
     * @param ModuleRegistry|ModuleRegistryView $registry Registry to inspect.
     */
    public function __construct(
        private readonly ModuleRegistry|ModuleRegistryView $registry,
    ) {
        parent::__construct();
    }

    /**
     * Executes the module listing command.
     *
     * @param InputInterface $input Console input.
     * @param OutputInterface $output Console output.
     *
     * @return int Command exit code.
     */
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        $definitions = $this->registry->definitions();

        if ($definitions === []) {
            $io->note('No modules registered.');

            return Command::SUCCESS;
        }

        $rows = [];

        foreach ($definitions as $definition) {
            $rows[] = [
                $definition->id,
                $definition->origin->value,
                $this->registry->isEnabled($definition->id)
                    ? 'enabled'
                    : 'disabled',
            ];
        }

        $io->table(
            ['Module', 'Origin', 'Status'],
            $rows,
        );

        return Command::SUCCESS;
    }
}
