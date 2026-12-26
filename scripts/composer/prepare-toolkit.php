<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Composer;

use RuntimeException;
use Throwable;

// The first installation runs before Composer has generated an autoloader.
require_once __DIR__ . '/ToolkitManifestGenerator.php';

/**
 * Replaces the local manifest only after the complete JSON has been written.
 */
function writeLocalManifest(string $directory, string $contents): void
{
    $path = $directory . '/composer.local.json';
    $temporary = tempnam($directory, 'nrt');

    if ($temporary === false) {
        throw new RuntimeException('Cannot create a temporary manifest.');
    }

    try {
        if (file_put_contents($temporary, $contents) !== strlen($contents)) {
            throw new RuntimeException('Cannot write the complete local manifest.');
        }

        if (!rename($temporary, $path)) {
            throw new RuntimeException('Cannot replace composer.local.json.');
        }
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
}

try {
    $directory = $argv[1] ?? dirname(__DIR__, 2) . '/packages/toolkit';
    $public = file_get_contents($directory . '/composer.json');
    if ($public === false) {
        throw new RuntimeException('Cannot read composer.json.');
    }

    $generator = new ToolkitManifestGenerator();
    writeLocalManifest($directory, $generator->generate($public));
} catch (Throwable $failure) {
    fwrite(STDERR, $failure->getMessage() . PHP_EOL);
    exit(1);
}
