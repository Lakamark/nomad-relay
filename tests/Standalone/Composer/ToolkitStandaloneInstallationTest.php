<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Composer;

use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitStandaloneWorkspace;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Exercises the Toolkit outside the monorepo using its public Composer files.
 */
final class ToolkitStandaloneInstallationTest extends TestCase
{
    /**
     * Start from the public manifest and lock without inherited local dependencies.
     */
    public function testPreparesAnIsolatedToolkitCheckout(): void
    {
        $source = dirname(__DIR__, 3) . '/packages/toolkit';
        $lab = sys_get_temp_dir() . '/nomadrelay standalone ' . bin2hex(random_bytes(8));
        $checkout = $lab . '/toolkit';
        $files = new Filesystem();

        try {
            $files->mkdir($lab);
            $workspace = new ToolkitStandaloneWorkspace($files);
            $workspace->prepare($source, $checkout);

            foreach (['composer.json', 'composer.lock'] as $file) {
                $this->assertFileEquals($source . '/' . $file, $checkout . '/' . $file);
            }

            $this->assertDirectoryExists($checkout . '/src');
            $this->assertDirectoryExists($checkout . '/tests');
            $this->assertFileDoesNotExist($checkout . '/composer.local.json');
            $this->assertFileDoesNotExist($checkout . '/composer.local.lock');
            $this->assertDirectoryDoesNotExist($checkout . '/vendor');
            $this->assertDirectoryDoesNotExist($lab . '/core');
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Install Core and development tools from the public lock without a sibling checkout.
     */
    public function testInstallsLockedDependenciesWithDevelopmentTools(): void
    {
        $source = dirname(__DIR__, 3) . '/packages/toolkit';
        $lab = sys_get_temp_dir() . '/nomadrelay dev install ' . bin2hex(random_bytes(8));
        $checkout = $lab . '/toolkit';
        $files = new Filesystem();

        try {
            $files->mkdir($lab);
            $workspace = new ToolkitStandaloneWorkspace($files);
            $workspace->prepare($source, $checkout);

            $this->assertDirectoryDoesNotExist($checkout . '/vendor');
            $this->assertDirectoryDoesNotExist($lab . '/core');

            $workspace->installWithDevDependencies($checkout);

            $this->assertFileExists($checkout . '/vendor/autoload.php');
            $this->assertFileExists($checkout . '/vendor/lakamark/nomad-relay-core/composer.json');
            $this->assertFileExists($checkout . '/vendor/bin/phpunit');
            $this->assertFileEquals($source . '/composer.json', $checkout . '/composer.json');
            $this->assertFileEquals($source . '/composer.lock', $checkout . '/composer.lock');
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Install the public runtime dependencies without development tools in a fresh checkout.
     */
    public function testInstallsLockedDependenciesWithoutDevelopmentTools(): void
    {
        $source = dirname(__DIR__, 3) . '/packages/toolkit';
        $lab = sys_get_temp_dir() . '/nomadrelay runtime install ' . bin2hex(random_bytes(8));
        $checkout = $lab . '/toolkit';
        $files = new Filesystem();

        try {
            $files->mkdir($lab);
            $workspace = new ToolkitStandaloneWorkspace($files);
            $workspace->prepare($source, $checkout);

            $this->assertDirectoryDoesNotExist($checkout . '/vendor');
            $this->assertDirectoryDoesNotExist($lab . '/core');

            $workspace->installWithoutDevDependencies($checkout);

            $this->assertFileExists($checkout . '/vendor/autoload.php');
            $this->assertFileExists($checkout . '/vendor/lakamark/nomad-relay-core/composer.json');
            $this->assertDirectoryDoesNotExist($checkout . '/vendor/phpunit/phpunit');
            $this->assertDirectoryDoesNotExist($checkout . '/vendor/phpstan/phpstan');
            $this->assertDirectoryDoesNotExist($checkout . '/vendor/squizlabs/php_codesniffer');
            $this->assertFileDoesNotExist($checkout . '/vendor/bin/phpunit');
            $this->assertFileEquals($source . '/composer.json', $checkout . '/composer.json');
            $this->assertFileEquals($source . '/composer.lock', $checkout . '/composer.lock');
        } finally {
            $files->remove($lab);
        }
    }
}
