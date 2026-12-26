<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use NomadRelay\Monorepo\Tests\Fixtures\Composer\InvalidJsonProvider;
use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitComposerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Checks local audit routing without contacting external advisory services.
 */
final class ToolkitAuditTest extends ToolkitComposerTestCase
{
    /**
     * Audits a populated local lock without a public manifest or installed packages.
     */
    public function testAuditsLocalLockWithoutInstalledDependencies(): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay audit ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $files = new Filesystem();

        try {
            $this->createLockedLocalManifest($files, $lab);
            $manifest = file_get_contents($toolkit . '/composer.local.json');
            $lock = file_get_contents($toolkit . '/composer.local.lock');
            $this->assertIsString($manifest);
            $this->assertIsString($lock);
            $packages = json_decode($lock, true, flags: JSON_THROW_ON_ERROR)['packages'];
            $this->assertSame('lakamark/nomad-relay-core', $packages[0]['name']);
            $this->assertFileDoesNotExist($toolkit . '/composer.json');
            $this->assertFileDoesNotExist($toolkit . '/composer.lock');
            $this->assertDirectoryDoesNotExist($toolkit . '/vendor');

            $output = $this->runComposer($lab, 'audit:toolkit:local');

            $this->assertStringContainsString('No security vulnerability advisories found', $output);
            $this->assertSame($manifest, file_get_contents($toolkit . '/composer.local.json'));
            $this->assertSame($lock, file_get_contents($toolkit . '/composer.local.lock'));
            $this->assertDirectoryDoesNotExist($toolkit . '/vendor');
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Rejects a missing local manifest even when the public audit succeeds.
     */
    #[DataProvider('missingLocalManifestProvider')]
    public function testRejectsMissingLocalManifestWithoutPublicFallback(bool $keepLocalLock): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay audit ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $files = new Filesystem();

        try {
            $this->createLockedLocalManifest($files, $lab);
            $files->rename($toolkit . '/composer.local.json', $toolkit . '/composer.json');
            $files->copy($toolkit . '/composer.local.lock', $toolkit . '/composer.lock');
            if (!$keepLocalLock) {
                $files->remove($toolkit . '/composer.local.lock');
            }

            // Prove that selecting the public pair by mistake would succeed.
            $this->runComposer($lab, 'audit:toolkit');
            $this->assertFileDoesNotExist($toolkit . '/composer.local.json');
            $this->assertSame($keepLocalLock, is_file($toolkit . '/composer.local.lock'));
            $entries = scandir($toolkit);
            $this->assertIsArray($entries);
            $before = [];
            foreach (['composer.json', 'composer.lock', 'composer.local.lock'] as $file) {
                if (is_file($toolkit . '/' . $file)) {
                    $before[$file] = file_get_contents($toolkit . '/' . $file);
                    $this->assertIsString($before[$file]);
                }
            }

            $output = $this->runComposer($lab, 'audit:toolkit:local', expectedStatus: 1);

            $this->assertStringContainsString('composer.local.json', $output);
            $this->assertSame($entries, scandir($toolkit));
            foreach ($before as $file => $bytes) {
                $this->assertSame($bytes, file_get_contents($toolkit . '/' . $file), $file);
            }
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Covers both a fresh checkout and an orphaned local lock.
     *
     * @return iterable<string, array{bool}>
     */
    public static function missingLocalManifestProvider(): iterable
    {
        yield 'both local files absent' => [false];
        yield 'local lock still present' => [true];
    }

    /**
     * A working vendor audit must not mask a missing local lock.
     */
    public function testRejectsMissingLocalLockWithoutFallingBackToVendor(): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay audit ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $lock = $toolkit . '/composer.local.lock';
        $installed = $toolkit . '/vendor/composer/installed.json';
        $files = new Filesystem();

        try {
            $original = $this->createLocalManifest($files, $lab);
            $data = json_decode($original, true, flags: JSON_THROW_ON_ERROR);
            // Mirror the fixture to avoid creating a Windows junction during setup.
            $data['repositories'][0]['options']['symlink'] = false;
            $manifest = json_encode($data, JSON_THROW_ON_ERROR);
            $files->dumpFile($toolkit . '/composer.local.json', $manifest);
            $this->runComposer($toolkit, 'update --no-scripts --no-audit', 'composer.local.json');
            $this->assertFileExists($lock);
            $this->assertFileExists($toolkit . '/vendor/lakamark/nomad-relay-core/composer.json');
            $before = file_get_contents($installed);
            $this->assertIsString($before);
            $files->remove($lock);

            // Prove the installed package can be audited without a lock.
            $control = $this->runComposer($toolkit, 'audit', 'composer.local.json');
            $this->assertStringContainsString('No security vulnerability advisories found', $control);
            $this->assertFileDoesNotExist($lock);

            $output = $this->runComposer($lab, 'audit:toolkit:local', expectedStatus: 1);

            $this->assertFileDoesNotExist($lock);
            $this->assertSame($manifest, file_get_contents($toolkit . '/composer.local.json'));
            $this->assertSame($before, file_get_contents($installed));
            $this->assertStringContainsString('composer.lock', $output);
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Rejects malformed lock bytes without repairing the lock or changing the manifest.
     */
    #[DataProviderExternal(InvalidJsonProvider::class, 'invalidJsonProvider')]
    public function testRejectsInvalidLocalLockWithoutModifyingFiles(string $invalid): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay audit ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $lock = $toolkit . '/composer.local.lock';
        $files = new Filesystem();

        try {
            $manifest = $this->createLocalManifest($files, $lab);
            $files->dumpFile($lock, $invalid);
            $this->assertSame($invalid, file_get_contents($lock));

            $output = $this->runComposer($lab, 'audit:toolkit:local', expectedStatus: 1);

            $this->assertSame($invalid, file_get_contents($lock));
            $this->assertSame($manifest, file_get_contents($toolkit . '/composer.local.json'));
            $this->assertFileDoesNotExist($toolkit . '/composer.lock');
            $this->assertDirectoryDoesNotExist($toolkit . '/vendor');
            $this->assertStringContainsString('composer.local.lock', $output);
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * A malformed lock must affect only the audit that selects it.
     */
    #[DataProvider('independentAuditProvider')]
    public function testAuditsLocksIndependently(
        string $invalidLock,
        string $passingCommand,
        string $failingCommand,
    ): void {
        $lab = sys_get_temp_dir() . '/nomadrelay audit ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $files = new Filesystem();

        try {
            $this->createLockedLocalManifest($files, $lab);
            $files->copy($toolkit . '/composer.local.json', $toolkit . '/composer.json');
            $files->copy($toolkit . '/composer.local.lock', $toolkit . '/composer.lock');
            $files->dumpFile($toolkit . '/' . $invalidLock, '{"packages":[');

            $before = [];
            foreach (['composer.json', 'composer.lock', 'composer.local.json', 'composer.local.lock'] as $file) {
                $before[$file] = file_get_contents($toolkit . '/' . $file);
                $this->assertIsString($before[$file]);
            }

            $output = $this->runComposer($lab, $passingCommand);
            $this->assertStringContainsString('No security vulnerability advisories found', $output);
            $this->assertAuditFilesUnchanged($toolkit, $before);

            $error = $this->runComposer($lab, $failingCommand, expectedStatus: 1);
            $this->assertStringContainsString($invalidLock, $error);
            $this->assertAuditFilesUnchanged($toolkit, $before);
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Identifies which audit should succeed and which should reject each broken lock.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function independentAuditProvider(): iterable
    {
        yield 'invalid public lock' => ['composer.lock', 'audit:toolkit:local', 'audit:toolkit'];
        yield 'invalid local lock' => ['composer.local.lock', 'audit:toolkit', 'audit:toolkit:local'];
    }

    /**
     * Compares each manifest and lock byte for byte after one audit.
     *
     * @param array<string, string> $before
     */
    private function assertAuditFilesUnchanged(string $toolkit, array $before): void
    {
        foreach ($before as $file => $bytes) {
            $this->assertSame($bytes, file_get_contents($toolkit . '/' . $file), $file);
        }
    }
}
