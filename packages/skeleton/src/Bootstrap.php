<?php

declare(strict_types=1);

namespace App;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use Symfony\Component\Console\Application;

/** Wire the application's HTTP and console entry points to the same Core runtime. */
final readonly class Bootstrap
{
    public ApplicationRuntime $runtime;
    private ModuleRegistry $modules;

    /**
     * Register modules before Core constructs the router shared by HTTP and the CLI.
     *
     * @param array<string, array{class: class-string, origin: \NomadRelay\Modules\ModuleOrigin, enabled: bool}>|null $modules
     *     Override the default configuration for an isolated application instance.
     */
    public function __construct(?array $modules = null)
    {
        $modules ??= require dirname(__DIR__) . '/config/modules.php';
        $this->modules = new ModuleRegistry();

        foreach ($modules as $id => $module) {
            if (!is_bool($module['enabled'] ?? null)) {
                throw new \InvalidArgumentException("Module $id requires a boolean enabled flag.");
            }

            $this->modules->register(new ModuleDefinition($id, $module['class'], $module['origin']));
            if ($module['enabled']) {
                $this->modules->enable($id);
            }
        }

        $container = new ContainerFactory()->create();
        $this->runtime = $container->get(ApplicationFactory::class)->createRuntime($this->modules);
    }

    /** Build the CLI only when needed and diagnose the application's actual routes. */
    public function console(): Application
    {
        $router = $this->runtime->router;

        return new ConsoleFactory()->create('NomadRelay Skeleton', 'dev', [
            new ModuleListCommand($this->modules),
            new RouteListCommand($router),
            new DiagnosticRunCommand(new DiagnosticRunner(), [new RouteConflictDiagnostic($router)]),
        ]);
    }
}
