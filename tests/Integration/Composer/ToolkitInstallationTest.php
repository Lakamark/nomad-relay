<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration\Composer;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Exercises the real root install script with two isolated, offline packages.
 */
final class ToolkitInstallationTest extends TestCase
{
    /**
     * Installs the sibling checkout while preserving the public release lock.
     */
    public function testInstallsToolkitWithLocalCore(): void
    {
        $root = dirname(__DIR__, 3);
        $lab = sys_get_temp_dir() . '/nomadrelay install ' . bin2hex(random_bytes(8));
        $toolkit = $lab . '/packages/toolkit';
        $core = $lab . '/packages/core';
        $name = 'lakamark/nomad-relay-core';
        $files = new Filesystem();

        try {
            $files->mkdir([$toolkit, $core, $lab . '/scripts/composer']);
            $files->copy($root . '/composer.json', $lab . '/composer.json');
            $files->copy($root . '/scripts/composer/prepare-toolkit.php', $lab . '/scripts/composer/prepare-toolkit.php');
            $files->dumpFile($core . '/composer.json', json_encode(['name' => $name], JSON_THROW_ON_ERROR));

            // A release without downloads gives Composer a real public lock to preserve.
            $public = json_encode([
                'name' => 'lakamark/nomad-relay-toolkit',
                'require' => [$name => '^0.1.0-alpha.5'],
                'repositories' => [
                    ['type' => 'package', 'package' => [
                        'name' => $name,
                        'version' => '0.1.0-alpha.5',
                        'type' => 'metapackage',
                    ]],
                    ['packagist.org' => false],
                ],
            ], JSON_THROW_ON_ERROR);
            $files->dumpFile($toolkit . '/composer.json', $public);
            $this->runComposer($toolkit, 'update --no-install --no-audit --no-scripts');
            $lock = file_get_contents($toolkit . '/composer.lock');
            $this->assertIsString($lock);
            $this->assertFileDoesNotExist($toolkit . '/composer.local.json');

            $this->runComposer($lab, 'install:toolkit');

            $this->assertFileExists($toolkit . '/composer.local.json');
            $this->assertFileExists($toolkit . '/composer.local.lock');
            $this->assertSame($public, file_get_contents($toolkit . '/composer.json'));
            $this->assertSame($lock, file_get_contents($toolkit . '/composer.lock'));

            $local = json_decode(file_get_contents($toolkit . '/composer.local.lock'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame($name, $local['packages'][0]['name']);
            $this->assertSame('dev-main', $local['packages'][0]['version']);
            $this->assertSame('path', $local['packages'][0]['dist']['type']);

            // A new file must be visible through a symlink or Windows junction.
            $files->dumpFile($core . '/linked.txt', 'linked');
            $this->assertFileExists($toolkit . '/vendor/' . $name . '/linked.txt');
        } finally {
            $this->detachCoreLink($toolkit . '/vendor/' . $name);
            $files->remove($lab);
        }
    }

    /**
     * Detaches the Composer directory link before recursive cleanup.
     */
    private function detachCoreLink(string $link): void
    {
        $link = str_replace('/', DIRECTORY_SEPARATOR, $link);
        clearstatcache(true, $link);

        // Composer can create a Windows junction that is_link() does not detect.
        // Only remove the directory entry in the temporary vendor tree.
        if (PHP_OS_FAMILY === 'Windows') {
            if (is_dir($link) || is_link($link)) {
                rmdir($link);
            }

            return;
        }

        if (is_link($link)) {
            unlink($link);
        }
    }

    /**
     * Runs Composer offline with a private home and a shared output log.
     */
    private function runComposer(string $directory, string $arguments): void
    {
        $env = getenv();
        unset($env['COMPOSER'], $env['COMPOSER_VENDOR_DIR']);
        $env['COMPOSER_HOME'] = $directory . '/.composer-home';
        $env['COMPOSER_DISABLE_NETWORK'] = '1';
        $log = $directory . '/composer-output.log';
        $process = proc_open(
            'composer --no-interaction --no-plugins ' . $arguments,
            [1 => ['file', $log, 'w'], 2 => ['redirect', 1]],
            $pipes,
            $directory,
            $env,
        );
        $this->assertIsResource($process);
        $this->assertSame(0, proc_close($process), (string) file_get_contents($log));
    }
}
