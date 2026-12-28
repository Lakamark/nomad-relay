<?php

/**
 * Execute the shared Skeleton bootstrap in an isolated PHP process
 * and report application configuration failures to the parent test.
 */

declare(strict_types=1);

use NomadRelay\Exception\Configuration\InvalidConfigurationException;

$directory = $argv[1];

require $directory . '/vendor/autoload.php';

try {
    require $directory . '/bootstrap/app.php';
} catch (InvalidConfigurationException $exception) {
    fwrite(STDERR, $exception->getMessage());

    exit(2);
}
