<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Console;

use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Configuration\GeneratorConfig;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Toolkit\Console\Wizard\ControllerWizard;
use NomadRelay\Toolkit\Console\Wizard\ModuleWizard;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use Symfony\Component\Console\Command\Command;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Creates Toolkit generator commands using the bundled templates
 * and an application-provided generator configuration.
 *
 * Applications remain responsible for registering the returned
 * commands alongside their own console commands.
 */
final readonly class GeneratorCommandFactory
{
    /**
     * Create the module and controller generation commands.
     *
     * Both generators share the same template environment,
     * file generator and application configuration.
     *
     * @param GeneratorConfig $config Application generation settings.
     *
     * @return list<Command>
     */
    public function create(GeneratorConfig $config): array
    {
        $twig = new Environment(
            new FilesystemLoader(
                dirname(__DIR__, 2) . '/templates/module'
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
                $config->moduleDirectory,
                $config->moduleNamespace,
            ),
            new MakeControllerCommand(
                $controllers,
                $config->moduleDirectory,
                $config->moduleNamespace,
            ),
        ];
    }
}
