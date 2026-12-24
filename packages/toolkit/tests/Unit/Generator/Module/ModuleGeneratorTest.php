<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Module;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationResult;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use NomadRelay\Toolkit\Tests\Support\GeneratorUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\RandomException;
use Symfony\Component\Filesystem\Path;
use Throwable;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Tests Community module scaffolding.
 */
final class ModuleGeneratorTest extends GeneratorUnitTestCase
{
    public function testGenerationOptionsApplyOnlyToTheCurrentCall(): void
    {
        $directory = Path::join($this->filesystem->createTemporaryDirectory(), 'Modules');

        $generator = $this->createModuleGenerator([
            'Module.php.twig' => '{{ className }}',
        ]);

        $preview = $generator->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules',
            options: new ModuleGenerationOptions(dryRun: true),
        );

        $this->assertDirectoryDoesNotExist($directory);
        $this->assertSame(Path::join($directory, 'Weather', 'WeatherModule.php'), $preview);

        $path = $generator->generate('Weather', $directory, 'App\\Modules');

        $this->assertSame($preview, $path);
        $this->assertSame('WeatherModule', file_get_contents($path));
    }

    /**
     * @throws RandomException
     * @throws Error
     */
    public function testPassesModuleVariablesToTemplate(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $fileGenerator = new FileGenerator();

        $generator = $this->createModuleGenerator([
            'Module.php.twig' => '{{ namespace }}|{{ className }}',
        ]);

        $path = $generator->generate(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
        );

        $this->assertSame(
            'App\\Modules\\Community\\Weather|WeatherModule',
            file_get_contents($path),
        );
    }

    /**
     * @throws RandomException
     * @throws Error
     */
    public function testRejectsExistingModuleFile(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $fileGenerator = new FileGenerator();

        $generator = $this->createModuleGenerator([
            'Module.php.twig' => 'Generated module',
        ]);

        $path = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $originalContents = 'Existing module contents';

        $fileGenerator->generate(
            path: $path,
            contents: $originalContents,
        );

        try {
            $this->expectException(
                FileGenerationException::class,
            );

            $generator->generate(
                name: 'Weather',
                baseDirectory: $directory,
                baseNamespace: 'App\\Modules\\Community',
            );
        } finally {
            $this->assertFileExists($path);

            $this->assertSame(
                $originalContents,
                file_get_contents($path),
            );
        }
    }

    /**
     * @param array<string, string> $templates
     * @param class-string<Throwable> $expectedException
     *
     * @throws RandomException
     * @throws Error
     */
    #[DataProvider('invalidTemplateProvider')]
    public function testDoesNotCreateModuleWhenRenderingFails(
        array $templates,
        string $expectedException,
    ): void {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $generator = $this->createModuleGenerator($templates);

        $moduleDirectory = Path::join(
            $directory,
            'Weather',
        );

        try {
            $this->expectException($expectedException);

            $generator->generate(
                name: 'Weather',
                baseDirectory: $directory,
                baseNamespace: 'App\\Modules\\Community',
            );
        } finally {
            $this->assertDirectoryDoesNotExist(
                $moduleDirectory,
            );
        }
    }

    /**
     * @throws RandomException
     * @throws Error
     */
    #[DataProvider('validModuleNameProvider')]
    public function testGeneratesModuleFile(string $name): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $generator = $this->createModuleGenerator([
            'Module.php.twig' => 'Generated module',
        ]);

        $expectedPath = Path::join(
            $directory,
            $name,
            $name . 'Module.php',
        );

        $generatedPath = $generator->generate(
            name: $name,
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules\\Community',
        );

        $this->assertSame(
            $expectedPath,
            $generatedPath,
        );

        $this->assertFileExists($expectedPath);

        $this->assertSame(
            'Generated module',
            file_get_contents($expectedPath),
        );
    }

    public function testGeneratesFilesAndReturnsGenerationResult(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $generator = $this->createModuleGenerator();

        $result = $generator->generateFiles(
            name: 'Weather',
            baseDirectory: $directory,
            baseNamespace: 'App\\Modules',
        );

        $expectedPath = Path::join(
            $directory,
            'Weather',
            'WeatherModule.php',
        );

        $this->assertInstanceOf(ModuleGenerationResult::class, $result);
        $this->assertFalse($result->dryRun);
        $this->assertCount(1, $result);
        $this->assertSame([$expectedPath], $result->paths());
        $this->assertFileExists($expectedPath);

        $this->assertSame(
            'Generated WeatherModule',
            $result->files[0]->contents,
        );

        $this->assertSame(
            $result->files[0]->contents,
            file_get_contents($expectedPath),
        );
    }

    /**
     * Verifies that invalid generation arguments are rejected
     * before rendering templates or creating module directories.
     */
    #[DataProvider('invalidGenerationArgumentProvider')]
    public function testRejectsInvalidGenerationArguments(
        string $name,
        ?string $baseDirectory,
        string $baseNamespace,
        string $expectedMessage,
    ): void {
        $twig = $this->createMock(Environment::class);

        $twig
            ->expects($this->never())
            ->method('render');

        $generator = new ModuleGenerator(
            new FileGenerator(),
            $twig,
        );

        $directory = $baseDirectory ?? Path::join(
            $this->filesystem->createTemporaryDirectory(),
            'Modules',
        );

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $this->expectExceptionMessageIs($expectedMessage);

        try {
            $generator->generate(
                name: $name,
                baseDirectory: $directory,
                baseNamespace: $baseNamespace,
            );
        } finally {
            if ($baseDirectory === null) {
                $this->assertDirectoryDoesNotExist($directory);
            }
        }
    }

    /**
     * Provides representative module names for filesystem
     * generation and destination path verification.
     *
     * @return iterable<string, array{string}>
     */
    public static function validModuleNameProvider(): iterable
    {
        yield 'Simple name' => ['Weather'];
        yield 'Compound name' => ['WeatherStation'];
        yield 'Name with digit' => ['Weather2'];
        yield 'Single letter' => ['A'];
        yield 'Uppercase name' => ['API'];
    }

    /**
     * Provides templates that cannot be rendered.
     *
     * @return iterable<
     *     string,
     *     array{array<string, string>, class-string<\Throwable>}
     * >
     */
    public static function invalidTemplateProvider(): iterable
    {
        yield 'Missing template' => [
            [],
            LoaderError::class,
        ];

        yield 'Invalid template syntax' => [
            ['Module.php.twig' => '{{ namespace + }}'],
            SyntaxError::class,
        ];

        yield 'Undefined template variable' => [
            ['Module.php.twig' => '{{ undefinedVariable }}'],
            RuntimeError::class,
        ];
    }

    /**
     * Provides invalid module generation arguments and their
     * expected validation messages.
     *
     * @return iterable<string, array{string, string|null, string, string}>
     */
    public static function invalidGenerationArgumentProvider(): iterable
    {
        yield 'invalid module name' => [
            'Weather-Forecast',
            null,
            'App\\Modules',
            'Module name must contain only ASCII letters and digits.',
        ];

        yield 'invalid namespace' => [
            'Weather',
            null,
            'App\\2Modules',
            'Namespace segments must not start with a digit.',
        ];

        yield 'empty base directory' => [
            'Weather',
            '',
            'App\\Modules',
            'The base directory must not be empty.',
        ];

        yield 'null byte in base directory' => [
            'Weather',
            "Modules\0Community",
            'App\\Modules',
            'The base directory must not contain null bytes.',
        ];

        yield 'stream wrapper' => [
            'Weather',
            'php://memory',
            'App\\Modules',
            'Stream wrappers are not supported.',
        ];
    }

    /** Prevents a preview from reporting an occupied destination as available. */
    public function testPreviewRejectsOccupiedDestination(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $generator = $this->createModuleGenerator();
        $generator->generate('Weather', $root, 'App');

        $this->expectException(FileGenerationException::class);
        $generator->generate('Weather', $root, 'App', new ModuleGenerationOptions(dryRun: true));
    }
}
