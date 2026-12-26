<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Fixtures\Composer\InvalidJsonProvider;
use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitComposerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Exercises the root Toolkit validation scripts with offline Composer fixtures.
 */
final class ToolkitValidationTest extends ToolkitComposerTestCase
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
     * Each command must read its own manifest and leave both file pairs intact.
     */
    #[DataProvider('independentValidationProvider')]
    public function testValidatesManifestsIndependently(
        string $invalidFile,
        string $failingCommand,
        string $passingCommand,
    ): void {
        $lab = sys_get_temp_dir() . '/nomadrelay validation ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $files = new Filesystem();

        try {
            $this->createLockedLocalManifest($files, $lab);

            // Start with identical synchronized pairs so only the invalid JSON differs.
            $files->copy($toolkit . '/composer.local.json', $toolkit . '/composer.json');
            $files->copy($toolkit . '/composer.local.lock', $toolkit . '/composer.lock');
            $files->dumpFile($toolkit . '/' . $invalidFile, '{"require":');

            $before = [];
            foreach (['composer.json', 'composer.lock', 'composer.local.json', 'composer.local.lock'] as $file) {
                $before[$file] = file_get_contents($toolkit . '/' . $file);
                $this->assertIsString($before[$file]);
            }

            $output = $this->runComposer($lab, $failingCommand, expectedStatus: 1);
            $this->assertStringContainsString($invalidFile, $output);
            $this->runComposer($lab, $passingCommand);

            foreach ($before as $file => $bytes) {
                $this->assertSame($bytes, file_get_contents($toolkit . '/' . $file), $file);
            }
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Pairs each invalid manifest with the command that should reject it.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function independentValidationProvider(): iterable
    {
        yield 'invalid public manifest' => ['composer.json', 'validate:toolkit', 'validate:toolkit:local'];
        yield 'invalid local manifest' => ['composer.local.json', 'validate:toolkit:local', 'validate:toolkit'];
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
}
