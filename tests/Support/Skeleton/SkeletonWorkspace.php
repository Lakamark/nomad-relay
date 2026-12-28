<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support\Skeleton;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Provides an isolated Skeleton workspace for standalone
 * HTTP, console and application bootstrap tests.
 */
final readonly class SkeletonWorkspace
{
    public string $directory;
    public string $skeleton;

    private Filesystem $files;

    /**
     * Prepare an isolated workspace location and resolve
     * the distributed Skeleton directory.
     */
    public function __construct()
    {
        $this->files = new Filesystem();

        $this->directory = sys_get_temp_dir()
            . '/nomadrelay-skeleton-'
            . bin2hex(random_bytes(8));

        $this->skeleton = dirname(__DIR__, 3)
            . '/packages/skeleton';
    }

    /**
     * Copy the shared application bootstrap and environment
     * configuration into the isolated workspace.
     */
    public function prepare(): void
    {
        $this->copy('bootstrap/app.php');
        $this->copy('config/environment.php');
    }

    /**
     * Copy a Skeleton file while preserving its relative path.
     *
     * @param string $path Relative Skeleton file path.
     */
    public function copy(string $path): void
    {
        $this->files->copy(
            $this->skeleton . '/' . $path,
            $this->directory . '/' . $path,
        );
    }

    /**
     * Copy a test fixture to a workspace-relative destination.
     *
     * @param string $source Absolute fixture path.
     * @param string $destination Relative workspace path.
     */
    public function copyFixture(
        string $source,
        string $destination,
    ): void {
        $this->files->copy(
            $source,
            $this->directory . '/' . $destination,
        );
    }

    /**
     * Configure the activation state of the default status
     * module without modifying the distributed Skeleton.
     */
    public function configureStatusModule(bool $enabled): void
    {
        $modules = require $this->skeleton . '/config/modules.php';

        $modules['nomadrelay.status']['enabled'] = $enabled;

        $this->files->dumpFile(
            $this->directory . '/config/modules.php',
            "<?php\n\nreturn " . var_export($modules, true) . ";\n",
        );
    }

    /**
     * Remove the isolated workspace and its generated files.
     */
    public function remove(): void
    {
        $this->files->remove($this->directory);
    }

    /**
     * Prepare an autoload entry point that reuses the installed
     * Skeleton dependencies without copying the vendor directory.
     */
    public function prepareAutoloader(): void
    {
        $autoload = $this->skeleton . '/vendor/autoload.php';

        $this->files->dumpFile(
            $this->directory . '/vendor/autoload.php',
            "<?php\n\nreturn require "
            . var_export($autoload, true)
            . ";\n",
        );
    }
}
