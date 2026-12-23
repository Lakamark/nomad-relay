<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console\Command\BuiltIn;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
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
     * Configures module generation arguments and options.
     *
     * Supports standard modules, HTTP modules and optional
     * attribute-based route discovery.
     */
    protected function configure(): void
    {
        $this->addArgument(
            'name',
            InputArgument::REQUIRED,
            'The module name.',
        );

        $this->addOption(
            'http',
            null,
            InputOption::VALUE_NONE,
            'Generate an HTTP-enabled module.',
        );

        $this->addOption(
            'attributes',
            null,
            InputOption::VALUE_NONE,
            'Enable attribute-based route discovery. Requires --http.',
        );

        $this->addOption(
            'dry-run',
            null,
            InputOption::VALUE_NONE,
            'Validate and render the template without writing files or checking write permissions.',
        );
    }

    /**
     * Generates or previews the requested Community module.
     *
     * Option compatibility is validated by ModuleGenerationOptions.
     * Template rendering and file creation are delegated to ModuleGenerator.
     *
     * @return int The Symfony Console command exit status.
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

        try {
            $options = new ModuleGenerationOptions(
                dryRun: $input->getOption('dry-run') === true,
                http: $input->getOption('http') === true,
                attributes: $input->getOption('attributes') === true,
            );

            $result = $this->generator->generateFiles(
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

        $io->success(
            $result->dryRun
                ? 'Would generate:'
                : 'Module generated successfully:',
        );

        $io->listing($result->paths());

        return Command::SUCCESS;
    }
}
