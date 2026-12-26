<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support\Composer;

use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Prepares a standalone Toolkit checkout from the monorepo working tree.
 */
final readonly class ToolkitStandaloneWorkspace
{
    /**
     * Share the filesystem used by the test to manage its temporary directory.
     */
    public function __construct(private Filesystem $files)
    {
    }

    /**
     * Copy the public Composer files, runtime assets and test suite into a fresh directory.
     *
     * The caller owns cleanup. Never mirror the package root because vendor may
     * contain a junction to the developer's Core checkout.
     */
    public function prepare(string $source, string $checkout): void
    {
        $this->files->mkdir($checkout);

        foreach (['composer.json', 'composer.lock', 'phpunit.xml.dist', 'phpstan.neon.dist', 'phpcs.xml.dist'] as $file) {
            $this->files->copy($source . '/' . $file, $checkout . '/' . $file);
        }

        foreach (['src', 'templates', 'tests'] as $directory) {
            $this->files->mirror($source . '/' . $directory, $checkout . '/' . $directory);
        }
    }

    /**
     * Install locked dependencies, including development tools, in the prepared checkout.
     *
     * @throws RuntimeException If the public lock is missing or Composer fails.
     */
    public function installWithDevDependencies(string $checkout): void
    {
        $this->installLockedDependencies($checkout, includeDev: true);
    }

    /**
     * Install only runtime dependencies from the public lock in the prepared checkout.
     *
     * @throws RuntimeException If the public lock is missing or Composer fails.
     */
    public function installWithoutDevDependencies(string $checkout): void
    {
        $this->installLockedDependencies($checkout, includeDev: false);
    }

    /**
     * Run Composer with the caller's download cache and child-only environment overrides.
     *
     * @throws RuntimeException If the public lock is missing or Composer fails.
     */
    private function installLockedDependencies(string $checkout, bool $includeDev): void
    {
        if (!is_file($checkout . '/composer.lock')) {
            throw new RuntimeException('The standalone Toolkit checkout requires a public lock file.');
        }

        $env = getenv();
        unset($env['COMPOSER_NO_DEV']);
        $env['COMPOSER'] = 'composer.json';
        $env['COMPOSER_VENDOR_DIR'] = 'vendor';
        $env['COMPOSER_BIN_DIR'] = 'vendor/bin';
        $env['COMPOSER_ROOT_VERSION'] = 'dev-main';

        $command = 'composer install --prefer-dist --no-interaction --quiet --no-plugins --no-scripts';
        if (!$includeDev) {
            $command .= ' --no-dev';
        }

        $process = proc_open(
            $command,
            [1 => STDOUT, 2 => STDERR],
            $pipes,
            $checkout,
            $env,
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start Composer for the standalone Toolkit checkout.');
        }

        $status = proc_close($process);
        if ($status !== 0) {
            throw new RuntimeException(sprintf('Standalone Toolkit installation failed with exit code %d.', $status));
        }
    }
}
