<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Controller;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;
use Symfony\Component\Filesystem\Path;

/**
 * Tests controller generation within existing Community modules.
 */
final class ControllerGeneratorTest extends GeneratorUnitTestCase
{
    public function testGeneratesControllerInExistingModule(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $modulePath = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $this->filesystem->createFile(
            path: $modulePath,
            contents: 'Existing module contents',
        );

        $generator = $this->createControllerGenerator();

        $path = $generator->generate(
            name: 'Forecast',
            moduleName: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules',
        );

        $expectedPath = Path::join(
            $directory,
            'Weather',
            'Controller',
            'ForecastController.php',
        );

        $this->assertSame($expectedPath, $path);
        $this->assertFileExists($expectedPath);

        $this->assertSame(
            'Generated ForecastController',
            file_get_contents($expectedPath),
        );

        $this->assertSame(
            'Existing module contents',
            file_get_contents($modulePath),
        );
    }

    public function testRejectsMissingModuleWithoutCreatingDirectories(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createControllerGenerator();

        $moduleDirectory = Path::join(
            $directory,
            'Weather',
        );

        try {
            $generator->generate(
                name: 'Forecast',
                moduleName: 'Weather',
                baseDirectory: $directory,
                baseNamespace: 'App\\Modules',
            );

            $this->fail('Expected a missing module to be rejected.');
        } catch (InvalidGenerationArgumentException) {
            $this->assertDirectoryDoesNotExist($moduleDirectory);
        }
    }

    public function testRejectsModuleDirectoryWithoutModuleFile(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $existingFile = Path::join(
            $directory,
            'Weather',
            'README.md',
        );

        $this->filesystem->createFile(
            path: $existingFile,
            contents: 'Existing documentation',
        );

        $generator = $this->createControllerGenerator();

        try {
            $generator->generate(
                name: 'Forecast',
                moduleName: 'Weather',
                baseDirectory: $directory,
                baseNamespace: 'App\\Modules',
            );

            $this->fail('Expected a missing module file to be rejected.');
        } catch (InvalidGenerationArgumentException) {
            $this->assertDirectoryDoesNotExist(
                Path::join($directory, 'Weather', 'Controller'),
            );

            $this->assertSame(
                'Existing documentation',
                file_get_contents($existingFile),
            );
        }
    }
}
