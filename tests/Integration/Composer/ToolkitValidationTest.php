<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Fixtures\Composer\InvalidJsonProvider;
use NomadRelay\Monorepo\Tests\Support\Composer\ComposerCommandTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Exercises the root Toolkit validation scripts with offline Composer fixtures.
 */
final class ToolkitValidationTest extends ComposerCommandTestCase
{
    /**
     * Accepts a synchronized local lock without relying on a public Toolkit manifest.
     */
    public function testValidatesLocalManifestWithSynchronizedLock(): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay validation ' . bin2hex(random_bytes(8));
        $files = new Filesystem();

        try {
            $this->createLockedLocalManifest($files, $lab);
            $this->runComposer($lab, 'validate:toolkit:local');
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Rejects a missing local manifest even when the public manifest is valid.
     */
    public function testRejectsMissingLocalManifestWithoutGeneratingFiles(): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay validation ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $files = new Filesystem();

        try {
            $files->mkdir($toolkit);
            $files->copy(dirname(__DIR__, 3) . '/composer.json', $lab . '/composer.json');
            $public = json_encode([
                'name' => 'lakamark/nomad-relay-toolkit',
                'description' => 'Public Toolkit validation fixture.',
                'license' => 'MIT',
                'require' => ['lakamark/nomad-relay-core' => '^0.1.0-alpha.5'],
                'repositories' => [['packagist.org' => false]],
            ], JSON_THROW_ON_ERROR);
            $files->dumpFile($toolkit . '/composer.json', $public);
            $this->runComposer($lab, 'validate:toolkit');
            $this->assertFileDoesNotExist($toolkit . '/composer.local.json');

            $output = $this->runComposer($lab, 'validate:toolkit:local', expectedStatus: 3);

            $this->assertStringContainsString('composer.local.json', $output);
            $this->assertFileDoesNotExist($toolkit . '/composer.local.json');
            $this->assertFileDoesNotExist($toolkit . '/composer.local.lock');
            $this->assertSame($public, file_get_contents($toolkit . '/composer.json'));
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * A valid local manifest without its lock must fail validation without repairs.
     */
    public function testRejectsMissingLocalLockWithoutGeneratingIt(): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay validation ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $files = new Filesystem();

        try {
            $original = $this->createLocalManifest($files, $lab);
            $this->runComposer($toolkit, 'validate --strict --no-check-lock', 'composer.local.json');
            $this->assertFileDoesNotExist($toolkit . '/composer.local.lock');

            $output = $this->runComposer($lab, 'validate:toolkit:local', expectedStatus: 1);

            $this->assertFileDoesNotExist($toolkit . '/composer.local.lock');
            $this->assertSame($original, file_get_contents($toolkit . '/composer.local.json'));
            $this->assertStringContainsString('composer.local.lock', $output);
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Rejects malformed local JSON without rewriting the input or the existing lock.
     */
    #[DataProviderExternal(InvalidJsonProvider::class, 'invalidJsonProvider')]
    public function testRejectsInvalidLocalJsonWithoutModifyingFiles(string $invalid): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay validation ' . bin2hex(random_bytes(8));
        $manifest = $lab . '/packages/toolkit/composer.local.json';
        $lock = $lab . '/packages/toolkit/composer.local.lock';
        $files = new Filesystem();

        try {
            $this->createLockedLocalManifest($files, $lab);
            $before = file_get_contents($lock);
            $this->assertIsString($before);
            $files->dumpFile($manifest, $invalid);
            $this->assertSame($invalid, file_get_contents($manifest));

            $output = $this->runComposer($lab, 'validate:toolkit:local', expectedStatus: 1);

            $this->assertSame($invalid, file_get_contents($manifest));
            $this->assertSame($before, file_get_contents($lock));
            $this->assertStringContainsString('composer.local.json', $output);
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Rejects dependency changes without repairing the lock or reverting the manifest.
     */
    #[DataProvider('dependencyChangesProvider')]
    public function testRejectsStaleLocalLockWithoutModifyingFiles(
        string $section,
        string $package,
        ?string $constraint,
    ): void {
        $lab = sys_get_temp_dir() . '/nomadrelay validation ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $manifest = $toolkit . '/composer.local.json';
        $lock = $toolkit . '/composer.local.lock';
        $files = new Filesystem();

        try {
            $this->createLockedLocalManifest($files, $lab);
            $before = file_get_contents($lock);
            $this->assertIsString($before);
            $data = json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);

            if ($constraint === null) {
                unset($data[$section][$package]);
                if ($data[$section] === []) {
                    unset($data[$section]);
                }
            } else {
                $data[$section][$package] = $constraint;
            }

            $updated = json_encode($data, JSON_THROW_ON_ERROR);
            $files->dumpFile($manifest, $updated);

            // The edited manifest must remain valid independently of the stale lock.
            $this->runComposer($toolkit, 'validate --strict --no-check-lock', 'composer.local.json');
            $this->assertSame($updated, file_get_contents($manifest));
            $this->assertSame($before, file_get_contents($lock));

            $output = $this->runComposer($lab, 'validate:toolkit:local', expectedStatus: 2);

            $this->assertSame($updated, file_get_contents($manifest));
            $this->assertSame($before, file_get_contents($lock));
            $this->assertStringContainsString('lock file is not up to date', $output);
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Changes one requirement at a time. A null constraint removes the package.
     *
     * @return iterable<string, array{string, string, string|null}>
     */
    public static function dependencyChangesProvider(): iterable
    {
        $core = 'lakamark/nomad-relay-core';

        yield 'new runtime dependency' => ['require', 'example/weather', '^1.0'];
        yield 'new development dependency' => ['require-dev', 'example/testing', '^1.0'];
        yield 'incompatible Core constraint' => ['require', $core, '^0.1.0-alpha.5'];
        yield 'removed Core dependency' => ['require', $core, null];
        yield 'new PHP platform requirement' => ['require', 'php', '^8.4.1'];
    }

    /**
     * Builds a verified lock once per PHP process for the fixed offline fixture.
     * Each test gets its own file. Only the original bytes are reused.
     */
    private function createLockedLocalManifest(Filesystem $files, string $lab): void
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
    private function createLocalManifest(Filesystem $files, string $lab): string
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
