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
     * Write the consumer manifest without resolving or installing dependencies.
     *
     * Only the unpublished Toolkit is mirrored from the sibling checkout.
     * Both alpha requirements are explicit to keep other packages stable.
     */
    public function prepareConsumer(string $application): void
    {
        $manifest = <<<'JSON'
            {
                "name": "nomadrelay-lab/consumer",
                "description": "Standalone NomadRelay Toolkit consumer laboratory.",
                "type": "project",
                "license": "MIT",
                "repositories": [
                    {
                        "type": "path",
                        "url": "../toolkit",
                        "options": {
                            "symlink": false,
                            "versions": {
                                "lakamark/nomad-relay-toolkit": "0.1.0-alpha.1"
                            }
                        }
                    }
                ],
                "require": {
                    "php": "^8.4.1",
                    "lakamark/nomad-relay-toolkit": "^0.1.0-alpha.1",
                    "lakamark/nomad-relay-core": "^0.1.0-alpha.5"
                }
            }
            JSON;

        $this->files->mkdir($application);
        $this->files->dumpFile($application . '/composer.json', $manifest . "\n");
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
     * Resolve and install runtime dependencies for a new consumer application.
     *
     * @throws RuntimeException If a lock already exists or Composer fails.
     */
    public function installConsumer(string $application): void
    {
        if (file_exists($application . '/composer.lock')) {
            throw new RuntimeException('The consumer application must start without a lock file.');
        }

        $this->runComposer($application, 'update --no-dev --optimize-autoloader');
    }

    /**
     * Install the public Toolkit lock with the selected development dependencies.
     *
     * @throws RuntimeException If the public lock is missing or Composer fails.
     */
    private function installLockedDependencies(string $checkout, bool $includeDev): void
    {
        if (!is_file($checkout . '/composer.lock')) {
            throw new RuntimeException('The standalone Toolkit checkout requires a public lock file.');
        }

        $this->runComposer($checkout, $includeDev ? 'install' : 'install --no-dev');
    }

    /**
     * Run a fixed Composer operation with a shared cache and child-only environment overrides.
     *
     * @param 'install'|'install --no-dev'|'update --no-dev --optimize-autoloader' $operation
     *
     * @throws RuntimeException If Composer cannot start or exits unsuccessfully.
     */
    private function runComposer(string $directory, string $operation): void
    {
        $env = getenv();
        unset($env['COMPOSER_NO_DEV']);
        $env['COMPOSER'] = 'composer.json';
        $env['COMPOSER_VENDOR_DIR'] = 'vendor';
        $env['COMPOSER_BIN_DIR'] = 'vendor/bin';
        $env['COMPOSER_ROOT_VERSION'] = 'dev-main';

        $command = 'composer ' . $operation . ' --prefer-dist --no-interaction --quiet --no-plugins --no-scripts';

        $process = proc_open(
            $command,
            [1 => STDOUT, 2 => STDERR],
            $pipes,
            $directory,
            $env,
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start Composer in the standalone workspace.');
        }

        $status = proc_close($process);
        if ($status !== 0) {
            throw new RuntimeException(sprintf('Composer %s failed with exit code %d.', $operation, $status));
        }
    }
}
