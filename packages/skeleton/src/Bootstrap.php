<?php

declare(strict_types=1);

namespace App;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use Symfony\Component\Console\Application;
use Symfony\Component\HttpFoundation\JsonResponse;

/** Wire the application's HTTP and console entry points to the same Core runtime. */
final readonly class Bootstrap
{
    public ApplicationRuntime $runtime;
    private ModuleRegistry $modules;

    /** Register application routes before building the router used by both entry points. */
    public function __construct()
    {
        $container = new ContainerFactory()->create();
        $this->modules = new ModuleRegistry();
        $this->runtime = $container->get(ApplicationFactory::class)->createRuntime(
            $this->modules,
            [
                new RouteDefinition(
                    name: 'app.status',
                    path: '/api/status',
                    methods: ['GET'],
                    handler: static fn (): JsonResponse => new JsonResponse(['status' => 'ok']),
                ),
            ],
        );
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
