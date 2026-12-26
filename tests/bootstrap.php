<?php

declare(strict_types=1);

// PHPUnit uses the Toolkit loader even when the root has no vendor directory.
$root = dirname(__DIR__);
$loader = require $root . '/packages/toolkit/vendor/autoload.php';
$manifest = json_decode(file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);

foreach ($manifest['autoload-dev']['psr-4'] as $prefix => $paths) {
    foreach ((array) $paths as $path) {
        $loader->addPsr4($prefix, $root . '/' . $path);
    }
}
