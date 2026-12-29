<?php

/**
 * Build the application console using the shared runtime.
 *
 * Register the default Core and Toolkit commands alongside
 * application-specific commands declared in config/console.php.
 */

declare(strict_types=1);

use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Toolkit\Configuration\GeneratorConfig;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Console\GeneratorCommandFactory;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;

$runtime = require __DIR__ . '/app.php';

if (!$runtime instanceof ApplicationRuntime) {
    throw new UnexpectedValueException(
        'The application bootstrap must return an ApplicationRuntime instance.'
    );
}

$projectDirectory = dirname(__DIR__);

$modules = $runtime->modules
    ?? throw new LogicException(
        'The application runtime must expose a module registry view.'
    );

$generatorConfig = GeneratorConfig::defaults($projectDirectory);
$applicationCommands = require $projectDirectory . '/config/console.php';

if (!is_array($applicationCommands)) {
    throw new InvalidArgumentException(
        'Console configuration must be an array.'
    );
}

return new ConsoleFactory()->create(
    name: 'NomadRelay Skeleton',
    version: 'dev',
    commands: [
        new ModuleListCommand($modules),
        new RouteListCommand($runtime->router),
        new DiagnosticRunCommand(
            new DiagnosticRunner(),
            [new RouteConflictDiagnostic($runtime->router)],
        ),
        ...new GeneratorCommandFactory()->create($generatorConfig),
        ...$applicationCommands,
    ],
);
