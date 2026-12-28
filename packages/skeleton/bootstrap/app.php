<?php

/**
 * Create the application runtime shared by HTTP and console entry points.
 */

declare(strict_types=1);

use App\Providers\ApplicationServiceProvider;
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Configuration\EnvironmentKeysLoader;

$projectDirectory = dirname(__DIR__);

$modules = require $projectDirectory . '/config/modules.php';

if (!is_array($modules)) {
    throw new InvalidArgumentException(
        'Module configuration must be an array.'
    );
}

return new ApplicationBootstrapper()->createRuntime(
    projectDirectory: $projectDirectory,
    environmentKeys: new EnvironmentKeysLoader()->load(
        $projectDirectory . '/config/environment.php'
    ),
    modules: $modules,
    provider: new ApplicationServiceProvider(),
);
