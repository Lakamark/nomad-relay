<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console\Command\BuiltIn;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\ModuleGenerationOptions;
use NomadRelay\Toolkit\Generator\ModuleGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Twig\Error\Error;

/**
 * Generates Community module scaffolding.
 */
#[AsCommand(
    name: 'make:module',
    description: 'Generates a Community module.',
)]
final class MakeModuleCommand extends Command
{
    /**
     * Creates the module scaffolding command.
     *
     * @param ModuleGenerator $generator Module generation service.
     * @param string $baseDirectory Base destination directory.
     * @param string $baseNamespace Base module namespace.
     */
    public function __construct(
        private readonly ModuleGenerator $generator,
        private readonly string $baseDirectory,
        private readonly string $baseNamespace,
    ) {
        parent::__construct();
    }

    /**
     * Generates the requested Community module.
     */
    protected function configure(): void
    {
        $this->addArgument(
            'name',
            InputArgument::REQUIRED,
            'The module name.',
        );

        $this->addOption(
            'dry-run',
            null,
            InputOption::VALUE_NONE,
            'Validate and render the template without writing files or checking write permissions.',
        );
    }

    /**
     * Generates the requested Community module.
     */
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);

        $name = $input->getArgument('name');

        if (!is_string($name)) {
            return Command::INVALID;
        }

        $options = new ModuleGenerationOptions(
            dryRun: $input->getOption('dry-run') === true,
        );

        try {
            $path = $this->generator->generate(
                name: $name,
                baseDirectory: $this->baseDirectory,
                baseNamespace: $this->baseNamespace,
                options: $options,
            );
        } catch (InvalidGenerationArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::INVALID;
        } catch (FileGenerationException | Error $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf(
            $options->dryRun ? 'Would generate: %s' : 'Module generated successfully: %s',
            $path,
        ));

        return Command::SUCCESS;
    }
}
