<?php

declare(strict_types=1);

/**
 * Load the standalone Skeleton dependencies for internal
 * monorepo tests and register the monorepo test namespace.
 */
$root = dirname(__DIR__, 3);

$loader = require $root . '/packages/skeleton/vendor/autoload.php';

$loader->addPsr4(
    'NomadRelay\\Monorepo\\Tests\\',
    $root . '/tests'
);
