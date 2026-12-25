<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Controller;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Filesystem\Path;
use Twig\Error\SyntaxError;

/**
 * Tests controller generation within existing Community modules.
 */
final class ControllerGeneratorTest extends GeneratorUnitTestCase
{
    public function testGeneratesControllerInExistingModule(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $modulePath = $this->createExistingModule($directory);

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
     * Verifies that generation never overwrites an existing
     * controller or modifies its parent module.
     */
    public function testRejectsExistingControllerFile(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $modulePath = $this->createExistingModule($directory);

        $controllerPath = Path::join(
            $directory,
            'Weather',
            'Controller',
            'ForecastController.php',
        );

        $this->filesystem->createFile(
            path: $controllerPath,
            contents: 'Existing controller contents',
        );

        $generator = $this->createControllerGenerator();

        $this->expectException(FileGenerationException::class);

        try {
            $generator->generate(
                name: 'Forecast',
                moduleName: 'Weather',
                baseDirectory: $directory,
                baseNamespace: 'App\\Modules',
            );
        } finally {
            $this->assertFileExists($controllerPath);
            $this->assertFileExists($modulePath);

            $this->assertSame(
                'Existing controller contents',
                file_get_contents($controllerPath),
            );

            $this->assertSame(
                'Existing module contents',
                file_get_contents($modulePath),
            );
        }
    }

    /**
     * Verifies that dry-run mode returns the expected controller
     * destination without creating files or directories.
     */
    public function testPreviewsControllerWithoutWritingFiles(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $modulePath = $this->createExistingModule($directory);

        $generator = $this->createControllerGenerator();

        $path = $generator->generate(
            name: 'Forecast',
            moduleName: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules',
            options: new ControllerGenerationOptions(
                dryRun: true,
            ),
        );

        $controllerDirectory = Path::join(
            $directory,
            'Weather',
            'Controller',
        );

        $expectedPath = Path::join(
            $controllerDirectory,
            'ForecastController.php',
        );

        $this->assertSame($expectedPath, $path);
        $this->assertFileDoesNotExist($expectedPath);
        $this->assertDirectoryDoesNotExist($controllerDirectory);

        $this->assertSame(
            'Existing module contents',
            file_get_contents($modulePath),
        );
    }

    /**
     * Verifies that preview mode renders the controller template
     * and reports syntax errors without creating files.
     */
    public function testDryRunRejectsInvalidControllerTemplate(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $this->createExistingModule($directory);

        $generator = $this->createControllerGenerator([
            'HttpController.php.twig' => '{{ className + }}',
        ]);

        $controllerDirectory = Path::join(
            $directory,
            'Weather',
            'Controller',
        );

        $this->expectException(SyntaxError::class);

        try {
            $generator->generate(
                name: 'Forecast',
                moduleName: 'Weather',
                baseDirectory: $directory,
                baseNamespace: 'App\\Modules',
                options: new ControllerGenerationOptions(
                    dryRun: true,
                ),
            );
        } finally {
            $this->assertDirectoryDoesNotExist($controllerDirectory);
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
     * Verifies that controller generation options and template
     * variables are correctly passed to Twig.
     */
    #[DataProvider('controllerTemplateOptionsProvider')]
    public function testPassesControllerVariablesToTemplate(
        bool $attributes,
        string $expectedAttributes,
    ): void {
        $directory = $this->filesystem->createTemporaryDirectory();

        $this->createExistingModule($directory);

        $generator = $this->createControllerGenerator([
            'HttpController.php.twig' =>
                '{{ namespace }}|{{ moduleName }}|{{ className }}|'
                . '{{ attributes ? "true" : "false" }}',
        ]);

        $path = $generator->generate(
            name: 'Forecast',
            moduleName: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
            options: new ControllerGenerationOptions(
                attributes: $attributes,
            ),
        );

        $this->assertSame(
            'App\\Modules\\Community\\Weather|Weather|ForecastController|'
            . $expectedAttributes,
            file_get_contents($path),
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

    /**
     * Provides controller routing options and their expected
     * Twig representations.
     *
     * @return iterable<string, array{bool, string}>
     */
    public static function controllerTemplateOptionsProvider(): iterable
    {
        yield 'explicit routing' => [false, 'false'];
        yield 'attribute-based routing' => [true, 'true'];
    }

    /** Prevents a preview from reporting an occupied destination as available. */
    public function testPreviewRejectsOccupiedDestination(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $generator = $this->createControllerGenerator();
        $this->createExistingModule($root);
        $generator->generate('Forecast', 'Weather', $root, 'App');

        $this->expectException(FileGenerationException::class);
        $generator->generate('Forecast', 'Weather', $root, 'App', new ControllerGenerationOptions(dryRun: true));
    }
}
