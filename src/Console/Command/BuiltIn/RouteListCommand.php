<?php

declare(strict_types=1);

namespace NomadRelay\Console\Command\BuiltIn;

use NomadRelay\Routing\Router;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Lists registered routes and their declared HTTP methods.
 */
#[AsCommand(
    name: 'route:list',
    description: 'Lists registered routes.',
)]
final class RouteListCommand extends Command
{
    /**
     * Creates the built-in route listing command.
     *
     * @param Router $router Router to inspect.
     */
    public function __construct(
        private readonly Router $router,
    ) {
        parent::__construct();
    }

    /**
     * Executes the route listing command.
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

        $definitions = $this->router->routes();

        if ($definitions === []) {
            $io->note('No routes registered.');

            return Command::SUCCESS;
        }

        $rows = [];

        foreach ($definitions as $definition) {
            $rows[] = [
                $definition->name,
                $definition->methods === []
                    ? 'ANY'
                    : implode(', ', $definition->methods),
                $definition->path,
            ];
        }

        $io->table(
            ['Name', 'Methods', 'Path'],
            $rows,
        );

        return Command::SUCCESS;
    }
}
