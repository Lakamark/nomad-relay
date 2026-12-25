<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console\Wizard;

use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationResult;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Offers optional module generation to commands and application installers. */
final readonly class ModuleWizard
{
    /** Reuse the caller's configured module templates and writer. */
    public function __construct(private ModuleGenerator $generator)
    {
    }

    /** Return null on cancellation. Propagate generation errors to the caller. */
    public function run(
        InputInterface $input,
        SymfonyStyle $io,
        string $name,
        string $baseDirectory,
        string $baseNamespace,
        ?ModuleGenerationOptions $options = null,
        ?string $controller = null,
    ): ?ModuleGenerationResult {
        if (!$input->isInteractive()) {
            return null;
        }

        $action = $options?->dryRun ? 'Preview' : 'Create';
        $type = $options?->http ? 'HTTP module' : 'module';
        if (!$io->confirm(sprintf('%s %s "%s"?', $action, $type, $name), false)) {
            return null;
        }

        if ($options === null) {
            $http = $controller !== null || $io->confirm("Enable HTTP support?", true);
            $options = new ModuleGenerationOptions(
                http: $http,
                attributes: $http && $io->confirm("Use attribute-based routing?", false),
            );
        }

        return $this->generator->generateFiles($name, $baseDirectory, $baseNamespace, $options, $controller);
    }
}
