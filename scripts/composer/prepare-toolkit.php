<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Composer;

use RuntimeException;
use stdClass;
use Throwable;

/**
 * Reads the public Toolkit manifest without changing its contents.
 * JSON objects remain objects, including empty configuration maps.
 */
function readToolkitManifest(string $path): stdClass
{
    $contents = file_get_contents($path);

    if ($contents === false) {
        throw new RuntimeException('Cannot read composer.json.');
    }

    $manifest = json_decode($contents, flags: JSON_THROW_ON_ERROR);

    $constraint = $manifest->require->{'lakamark/nomad-relay-core'} ?? null;

    if (!$manifest instanceof stdClass || !is_string($constraint) || trim($constraint) === '') {
        throw new RuntimeException('Expected a Toolkit manifest requiring NomadRelay Core.');
    }

    return $manifest;
}

/**
 * Links the sibling Core checkout under a predictable development version.
 *
 * @return array{type: string, url: string, options: array{symlink: bool, versions: array<string, string>}}
 */
function createLocalCoreRepository(): array
{
    return [
        'type' => 'path',
        'url' => '../core',
        'options' => [
            'symlink' => true,
            'versions' => [
                'lakamark/nomad-relay-core' => 'dev-main',
            ],
        ],
    ];
}

/**
 * Gives the sibling Core checkout priority while keeping other repositories.
 */
function encodeLocalManifest(stdClass $manifest): string
{
    $manifest->require->{'lakamark/nomad-relay-core'} = 'dev-main';

    $repositories = (array) ($manifest->repositories ?? []);
    $local = createLocalCoreRepository();

    foreach ($repositories as $key => $repository) {
        if (($repository->type ?? null) !== 'path' || !is_string($repository->url ?? null)) {
            continue;
        }

        // Normalize only for comparison so unrelated repository URLs stay untouched.
        $path = rtrim(str_replace('\\', '/', $repository->url), '/');

        if ($path === $local['url']) {
            unset($repositories[$key]);
        }
    }

    $manifest->repositories = [$local, ...$repositories];

    return json_encode(
        $manifest,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    ) . "\n";
}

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
    $manifest = readToolkitManifest($directory . '/composer.json');
    writeLocalManifest($directory, encodeLocalManifest($manifest));
} catch (Throwable $failure) {
    fwrite(STDERR, $failure->getMessage() . PHP_EOL);
    exit(1);
}
