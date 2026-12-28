<?php

/**
 * Execute shared Skeleton bootstraps in an isolated PHP process
 * and expose selected application settings captured by the probe
 * module during application boot.
 */

declare(strict_types=1);

use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Modules\EnvironmentProbeModule;

require dirname(__DIR__, 2) . '/bootstrap.php';

/**
 * Create a runtime from an isolated Skeleton workspace.
 *
 * Each bootstrap file executes within its own variable scope.
 */
function createSkeletonRuntime(string $directory): ApplicationRuntime
{
    return require $directory . '/bootstrap/app.php';
}

/**
 * Boot an application and capture the configuration received
 * by its environment probe module when registered.
 */
function bootSkeletonRuntime(
    ApplicationRuntime $runtime,
): ?ApplicationConfig {
    EnvironmentProbeModule::$loadedConfig = null;

    $runtime->application->boot();

    return EnvironmentProbeModule::$loadedConfig;
}

/**
 * Extract only the application settings required by
 * the runtime isolation tests.
 *
 * @return array{
 *     name: string,
 *     environment: string,
 *     debug: bool,
 *     locale: string
 * }
 */
function describeApplicationConfig(ApplicationConfig $config): array
{
    return [
        'name' => $config->name,
        'environment' => $config->environment->value,
        'debug' => $config->debug,
        'locale' => $config->locale,
    ];
}

try {
    $first = createSkeletonRuntime($argv[1]);

    if (!isset($argv[2])) {
        $config = bootSkeletonRuntime($first);

        if ($config !== null) {
            echo $config->name;
        }

        exit(0);
    }

    $second = createSkeletonRuntime($argv[2]);

    $home = bootSkeletonRuntime($first)
        ?? throw new LogicException(
            'The first application did not load its environment probe.'
        );

    $office = bootSkeletonRuntime($second)
        ?? throw new LogicException(
            'The second application did not load its environment probe.'
        );

    echo json_encode(
        [
            'independent' => $home !== $office,
            'home' => describeApplicationConfig($home),
            'office' => describeApplicationConfig($office),
        ],
        JSON_THROW_ON_ERROR,
    );
} catch (InvalidConfigurationException $exception) {
    fwrite(STDERR, $exception->getMessage());

    exit(2);
}
