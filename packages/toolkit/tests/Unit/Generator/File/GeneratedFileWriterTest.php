<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\File;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\File\GeneratedFile;
use NomadRelay\Toolkit\Generator\File\GeneratedFileWriter;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use Symfony\Component\Filesystem\Path;

/**
 * Tests filesystem writes for batches of generated files.
 */
final class GeneratedFileWriterTest extends TestBase
{
    public function testRejectsExistingDestinationBeforeWritingAnyFile(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $modulePath = Path::join($directory, 'WeatherModule.php');
        $controllerPath = Path::join($directory, 'WeatherController.php');

        $fileGenerator = new FileGenerator();

        $fileGenerator->generate(
            path: $controllerPath,
            contents: 'Existing controller',
        );

        $writer = new GeneratedFileWriter($fileGenerator);

        $files = [
            new GeneratedFile($modulePath, 'Generated module'),
            new GeneratedFile($controllerPath, 'Generated controller'),
        ];

        try {
            $writer->write($files);

            $this->fail('Expected an existing destination to be rejected.');
        } catch (FileGenerationException) {
            $this->assertFileDoesNotExist($modulePath);

            $this->assertSame(
                'Existing controller',
                file_get_contents($controllerPath),
            );
        }
    }

    public function testRejectsDuplicateDestinationsBeforeWritingAnyFile(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $path = Path::join($directory, 'WeatherModule.php');

        $writer = new GeneratedFileWriter(new FileGenerator());

        $files = [
            new GeneratedFile($path, 'First module'),
            new GeneratedFile($path, 'Second module'),
        ];

        try {
            $writer->write($files);

            $this->fail('Expected duplicate destinations to be rejected.');
        } catch (FileGenerationException) {
            $this->assertFileDoesNotExist($path);
        }
    }

    public function testRejectsEquivalentDestinationsBeforeWritingAnyFile(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $path = Path::join($directory, 'WeatherModule.php');
        $equivalentPath = $directory . '/./WeatherModule.php';

        $writer = new GeneratedFileWriter(new FileGenerator());

        $files = [
            new GeneratedFile($path, 'First module'),
            new GeneratedFile($equivalentPath, 'Second module'),
        ];

        try {
            $writer->write($files);

            $this->fail('Expected equivalent destinations to be rejected.');
        } catch (FileGenerationException) {
            $this->assertFileDoesNotExist($path);
        }
    }

    public function testWritesMultipleFilesWithTheirOriginalContents(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $modulePath = Path::join($directory, 'WeatherModule.php');
        $controllerPath = Path::join(
            $directory,
            'Controller',
            'WeatherController.php',
        );

        $writer = new GeneratedFileWriter(new FileGenerator());

        $files = [
            new GeneratedFile($modulePath, 'Generated module'),
            new GeneratedFile($controllerPath, 'Generated controller'),
        ];

        $writer->write($files);

        $this->assertFileExists($modulePath);
        $this->assertFileExists($controllerPath);

        $this->assertSame(
            'Generated module',
            file_get_contents($modulePath),
        );

        $this->assertSame(
            'Generated controller',
            file_get_contents($controllerPath),
        );
    }

    public function testRejectsDestinationsDifferingOnlyByCase(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $modulePath = Path::join($directory, 'WeatherModule.php');
        $duplicatePath = Path::join($directory, 'weathermodule.php');

        $writer = new GeneratedFileWriter(new FileGenerator());

        $files = [
            new GeneratedFile($modulePath, 'First module'),
            new GeneratedFile($duplicatePath, 'Second module'),
        ];

        try {
            $writer->write($files);

            $this->fail('Expected case-insensitive duplicates to be rejected.');
        } catch (FileGenerationException) {
            $this->assertFileDoesNotExist($modulePath);
            $this->assertFileDoesNotExist($duplicatePath);
        }
    }
}
