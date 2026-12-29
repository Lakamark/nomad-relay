<?php

declare(strict_types=1);

namespace App\Console;

use Composer\InstalledVersions;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Toolkit\Console\Wizard\ControllerWizard;
use NomadRelay\Toolkit\Console\Wizard\ModuleWizard;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Assembles Toolkit generation commands using the application
 * module directory and namespace.
 */
final readonly class GeneratorCommandFactory
{
    /**
     * Create the module and controller generation commands.
     *
     * @param string $projectDirectory Application root directory.
     *
     * @return list<Command>
     *
     * @throws RuntimeException If the Toolkit installation
     *     directory cannot be resolved.
     */
    public function create(string $projectDirectory): array
    {
        $toolkitDirectory = InstalledVersions::getInstallPath(
            'lakamark/nomad-relay-toolkit'
        ) ?? throw new RuntimeException(
            'Unable to resolve the Toolkit installation directory.'
        );

        $directory = $projectDirectory . '/src/Modules';
        $namespace = 'App\\Modules';

        $twig = new Environment(
            new FilesystemLoader(
                $toolkitDirectory . '/templates/module'
            ),
            [
                'autoescape' => false,
                'strict_variables' => true,
            ],
        );

        $files = new FileGenerator();

        $modules = new ModuleGenerator($files, $twig);

        $controllers = new ControllerWizard(
            new ControllerGenerator($files, $twig),
            new ModuleWizard($modules),
        );

        return [
            new MakeModuleCommand(
                $modules,
                $directory,
                $namespace,
            ),
            new MakeControllerCommand(
                $controllers,
                $directory,
                $namespace,
            ),
        ];
    }
}
