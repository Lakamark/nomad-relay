<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Composer;

use NomadRelay\Monorepo\Tests\Support\Composer\ToolkitStandaloneWorkspace;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Exercises the Toolkit as a dependency of an isolated PHP application.
 */
final class ToolkitConsumerTest extends TestCase
{
    /**
     * Allow both alpha packages while mirroring only the unpublished Toolkit.
     */
    public function testPreparesConsumerManifestWithPublicCoreAndMirroredToolkit(): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay consumer ' . bin2hex(random_bytes(8));
        $application = $lab . '/application';
        $files = new Filesystem();

        try {
            $files->mkdir($lab);
            $workspace = new ToolkitStandaloneWorkspace($files);
            $workspace->prepareConsumer($application);

            $this->assertFileExists($application . '/composer.json');
            $json = file_get_contents($application . '/composer.json');
            $this->assertIsString($json);
            $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

            $this->assertSame('project', $manifest['type']);
            $this->assertSame('stable', $manifest['minimum-stability'] ?? 'stable');
            $this->assertSame('^8.4.1', $manifest['require']['php']);
            $this->assertSame('^0.1.0-alpha.1', $manifest['require']['lakamark/nomad-relay-toolkit']);
            $this->assertSame('^0.1.0-alpha.5', $manifest['require']['lakamark/nomad-relay-core']);
            $this->assertSame([], $manifest['require-dev'] ?? []);

            $this->assertCount(1, $manifest['repositories']);
            $repository = $manifest['repositories'][0];
            $this->assertSame('path', $repository['type']);
            $this->assertSame('../toolkit', $repository['url']);
            $this->assertSame(false, $repository['options']['symlink']);
            $this->assertSame(
                ['lakamark/nomad-relay-toolkit' => '0.1.0-alpha.1'],
                $repository['options']['versions'],
            );

            $this->assertFileDoesNotExist($application . '/composer.lock');
            $this->assertDirectoryDoesNotExist($application . '/vendor');
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Resolve the consumer from scratch and verify that Toolkit is an independent copy.
     */
    public function testInstallsConsumerWithPublicCoreAndIndependentToolkitCopy(): void
    {
        $lab = sys_get_temp_dir() . '/nomadrelay consumer install ' . bin2hex(random_bytes(8));
        $checkout = $lab . '/toolkit';
        $application = $lab . '/application';
        $vendor = $application . '/vendor';
        $files = new Filesystem();

        try {
            $files->mkdir($lab);
            $workspace = new ToolkitStandaloneWorkspace($files);
            $workspace->prepare(dirname(__DIR__, 3) . '/packages/toolkit', $checkout);
            $workspace->prepareConsumer($application);

            $this->assertFileDoesNotExist($application . '/composer.lock');
            $this->assertDirectoryDoesNotExist($vendor);
            $this->assertDirectoryDoesNotExist($lab . '/core');

            $workspace->installConsumer($application);

            $this->assertFileExists($application . '/composer.lock');
            $this->assertFileExists($vendor . '/autoload.php');
            $this->assertFileExists($vendor . '/lakamark/nomad-relay-core/composer.json');
            $installed = $vendor . '/lakamark/nomad-relay-toolkit';
            $this->assertFileExists($installed . '/src/Diagnostic/DiagnosticRunner.php');

            // A junction or symlink would expose files created after installation.
            $files->dumpFile($checkout . '/source-only.txt', 'source');
            $this->assertFileDoesNotExist($installed . '/source-only.txt');

            $this->assertDirectoryDoesNotExist($vendor . '/phpunit/phpunit');
            $this->assertDirectoryDoesNotExist($vendor . '/phpstan/phpstan');
            $this->assertDirectoryDoesNotExist($vendor . '/squizlabs/php_codesniffer');

            $json = file_get_contents($application . '/composer.lock');
            $this->assertIsString($json);
            $lock = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            $packages = array_column($lock['packages'], null, 'name');
            $core = $packages['lakamark/nomad-relay-core'];
            $this->assertSame('zip', $core['dist']['type']);
            $this->assertSame('https://github.com/Lakamark/nomad-relay-core.git', $core['source']['url']);

            $this->assertConsumerDiagnostic($application, $files);
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Execute the consumer diagnostic in a separate PHP process using only the application autoloader.
     */
    private function assertConsumerDiagnostic(string $application, Filesystem $files): void
    {
        $fixture = dirname(__DIR__, 2) . '/Fixtures/Composer/consumer-diagnostic.php';
        $this->assertFileExists($fixture, 'The standalone consumer diagnostic fixture is missing.');
        $files->copy($fixture, $application . '/diagnostic.php');

        $output = $application . '/diagnostic-output.txt';
        $process = proc_open(
            [PHP_BINARY, '-d', 'auto_prepend_file=', 'diagnostic.php'],
            [1 => ['file', $output, 'w'], 2 => STDERR],
            $pipes,
            $application,
        );
        $this->assertIsResource($process);
        $this->assertSame(0, proc_close($process), 'The consumer diagnostic must exit successfully.');

        $json = file_get_contents($output);
        $this->assertIsString($json);
        $result = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(false, $result['phpunitAvailable']);
        $this->assertSame(1, $result['count']);
        $this->assertSame('consumer.ready', $result['code']);
        $this->assertSame(true, $result['success']);
        $this->assertSame(false, $result['hasErrors']);
    }
}
