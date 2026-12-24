<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console\Command\BuiltIn;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationOptions;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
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
/** Generates a controller in a Community module. */
#[AsCommand(
    name: 'make:controller',
    description: 'Generates a Community controller.',
)]
final class MakeControllerCommand extends Command
{
    /**
     * Creates the module scaffolding command.
     *
     * @param ControllerGenerator $generator Module generation service.
     * @param string $baseDirectory Base destination directory.
     * @param string $baseNamespace Base module namespace.
     */
    /** Uses the application-provided module root and namespace. */
    public function __construct(
        private readonly ControllerGenerator $generator,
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
    /** Declares the controller target and rendering flags. */
    protected function configure(): void
    {
        $this->addArgument(
            'name',
            InputArgument::REQUIRED,
            'The controller name.',
        );
        $this->addOption('module', null, InputOption::VALUE_REQUIRED, 'Target Community module (required).');
        $this->addOption('attributes', null, InputOption::VALUE_NONE, 'Generate a route attribute.');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Preview destinations without writing files.');
    }

    /** Translates generation results and exceptions into console output and exit codes. */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = $input->getArgument('name');
        $module = $input->getOption('module');
        if (!is_string($name) || !is_string($module)) {
            $io->error('A controller name and --module are required.');

            return Command::INVALID;
        }

        $options = new ControllerGenerationOptions(
            dryRun: $input->getOption('dry-run') === true,
            attributes: $input->getOption('attributes') === true,
        );

        try {
            $paths = [$this->generator->generate($name, $module, $this->baseDirectory, $this->baseNamespace, $options)];
        } catch (InvalidGenerationArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::INVALID;
        } catch (FileGenerationException | Error $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success($options->dryRun ? 'Would generate:' : 'Controller generated successfully:');
        $io->listing($paths);

        return Command::SUCCESS;
    }
}
