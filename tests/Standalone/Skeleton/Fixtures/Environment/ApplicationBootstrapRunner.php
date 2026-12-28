<?php

/**
 * Execute the shared Skeleton bootstrap in an isolated PHP process
 * and expose the application configuration received by the probe
 * module when registered.
 */

declare(strict_types=1);

use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Modules\EnvironmentProbeModule;

$directory = $argv[1];

require dirname(__DIR__, 2) . '/bootstrap.php';

try {
    $runtime = require $directory . '/bootstrap/app.php';

    $runtime->application->boot();

    $config = EnvironmentProbeModule::$loadedConfig;

    if ($config !== null) {
        echo $config->name;
    }
} catch (InvalidConfigurationException $exception) {
    fwrite(STDERR, $exception->getMessage());

    exit(2);
}
