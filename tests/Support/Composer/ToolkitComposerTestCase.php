<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support\Composer;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Shares offline Toolkit fixtures between validation and audit tests.
 */
abstract class ToolkitComposerTestCase extends ComposerCommandTestCase
{
    /**
     * Builds a verified lock once per PHP process for the fixed offline fixture.
     * Each test gets its own file. Only the original bytes are reused.
     */
    protected function createLockedLocalManifest(Filesystem $files, string $lab): void
    {
        $toolkit = $lab . '/packages/toolkit';
        static $verifiedLock = null;

        $this->createLocalManifest($files, $lab);
        $path = $toolkit . '/composer.local.lock';

        if ($verifiedLock !== null) {
            $files->dumpFile($path, $verifiedLock);
            return;
        }

        $this->runComposer($toolkit, 'update --no-install --no-audit --no-scripts', 'composer.local.json');
        $this->assertFileExists($path);
        $this->runComposer($toolkit, 'validate --strict --check-lock', 'composer.local.json');
        $bytes = file_get_contents($path);
        $this->assertIsString($bytes);
        $verifiedLock = $bytes;
    }

    /**
     * Creates an offline Core checkout and returns the exact local manifest bytes.
     */
    protected function createLocalManifest(Filesystem $files, string $lab): string
    {
        $toolkit = $lab . '/packages/toolkit';
        $core = $lab . '/packages/core';
        $name = 'lakamark/nomad-relay-core';

        $files->mkdir([$toolkit, $core]);
        $files->copy(dirname(__DIR__, 3) . '/composer.json', $lab . '/composer.json');
        $files->dumpFile($core . '/composer.json', json_encode(['name' => $name], JSON_THROW_ON_ERROR));

        $manifest = [
            'name' => 'lakamark/nomad-relay-toolkit',
            'description' => 'Local Toolkit validation fixture.',
            'license' => 'MIT',
            'require' => [$name => 'dev-main'],
            'repositories' => [
                [
                    'type' => 'path',
                    'url' => '../core',
                    'options' => ['symlink' => true, 'versions' => [$name => 'dev-main']],
                ],
                ['packagist.org' => false],
            ],
        ];
        $json = json_encode($manifest, JSON_THROW_ON_ERROR);
        $files->dumpFile($toolkit . '/composer.local.json', $json);

        return $json;
    }
}
