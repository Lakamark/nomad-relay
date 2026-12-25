<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console\Wizard;

use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationOptions;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Coordinates controller creation with optional HTTP module scaffolding. */
final readonly class ControllerWizard
{
    /** Accepts reusable services without depending on an application or command. */
    public function __construct(private ControllerGenerator $generator, private ModuleWizard $modules)
    {
    }

    /**
     * Generate or preview a controller, asking only when its module is missing.
     *
     * @return non-empty-list<string>|null Ordered paths or null when creation was declined or unavailable.
     */
    public function run(
        InputInterface $input,
        SymfonyStyle $io,
        string $name,
        string $module,
        string $baseDirectory,
        string $baseNamespace,
        ControllerGenerationOptions $options,
    ): ?array {
        if ($this->generator->hasTarget($name, $module, $baseDirectory, $baseNamespace)) {
            return [$this->generator->generate($name, $module, $baseDirectory, $baseNamespace, $options)];
        }

        $io->warning(sprintf('Module "%s" does not exist.', $module));

        return $this->modules->run(
            $input,
            $io,
            $module,
            $baseDirectory,
            $baseNamespace,
            new ModuleGenerationOptions(dryRun: $options->dryRun, http: true, attributes: $options->attributes),
            $name,
        )?->paths();
    }
}
