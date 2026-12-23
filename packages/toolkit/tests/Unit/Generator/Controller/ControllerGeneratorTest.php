<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Controller;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * Verifies that generation arguments are validated before
     * checking whether the target module exists.
     */
    #[DataProvider('invalidGenerationArgumentProvider')]
    public function testRejectsInvalidArgumentsBeforeCheckingModuleExistence(
        string $name,
        string $moduleName,
        ?string $baseDirectory,
        string $baseNamespace,
        string $expectedMessage,
    ): void {
        $generator = $this->createControllerGenerator();

        $directory = $baseDirectory
            ?? $this->filesystem->createTemporaryDirectory();

        $this->expectException(InvalidGenerationArgumentException::class);
        $this->expectExceptionMessageIs($expectedMessage);

        $generator->generate(
            name: $name,
            moduleName: $moduleName,
            baseDirectory: $directory,
            baseNamespace: $baseNamespace,
        );
    }

    /**
     * Provides invalid generation arguments and their expected
     * validation messages.
     *
     * @return iterable<string, array{string, string, string|null, string, string}>
     */
    public static function invalidGenerationArgumentProvider(): iterable
    {
        yield 'invalid controller name' => [
            'forecast',
            'Weather',
            null,
            'App\\Modules',
            'Invalid controller name "forecast". Expected PascalCase.',
        ];

        yield 'invalid module name' => [
            'Forecast',
            '../Weather',
            null,
            'App\\Modules',
            'Module name must contain only ASCII letters and digits.',
        ];

        yield 'invalid namespace' => [
            'Forecast',
            'Weather',
            null,
            'App\\2Modules',
            'Namespace segments must not start with a digit.',
        ];

        yield 'empty base directory' => [
            'Forecast',
            'Weather',
            '',
            'App\\Modules',
            'The base directory must not be empty.',
        ];
    }
}
