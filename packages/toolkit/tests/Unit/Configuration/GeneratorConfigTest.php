<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Configuration;

use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Toolkit\Configuration\GeneratorConfig;
use NomadRelay\Toolkit\Tests\Support\Trait\GenerationPathProviderTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the application conventions used by
 * NomadRelay Toolkit code generators.
 */
#[CoversClass(GeneratorConfig::class)]
final class GeneratorConfigTest extends TestCase
{
    use GenerationPathProviderTrait;

    /**
     * Verifies that default generator settings resolve the
     * application module directory and namespace.
     *
     * @param string $projectDirectory Application root directory.
     * @param string $expectedDirectory Expected module directory.
     */
    #[DataProvider('projectDirectoryProvider')]
    public function testCreatesDefaultGeneratorConfiguration(
        string $projectDirectory,
        string $expectedDirectory,
    ): void {
        $config = GeneratorConfig::defaults($projectDirectory);

        $this->assertSame(
            $expectedDirectory,
            $config->moduleDirectory,
            'The default module directory must follow application conventions.'
        );

        $this->assertSame(
            'App\\Modules',
            $config->moduleNamespace,
            'The default module namespace must follow application conventions.'
        );
    }

    /**
     * Verifies that custom generator settings preserve the supplied
     * namespace and normalize the destination directory.
     *
     * @param string $directory Custom module directory.
     * @param string $expectedDirectory Expected normalized directory.
     */
    #[DataProvider('baseDirectoryProvider')]
    public function testSupportsCustomGeneratorConfiguration(
        string $directory,
        string $expectedDirectory,
    ): void {
        $config = new GeneratorConfig(
            moduleDirectory: $directory,
            moduleNamespace: 'App\\Extensions',
        );

        $this->assertSame(
            $expectedDirectory,
            $config->moduleDirectory,
            'The custom module directory must be normalized.'
        );

        $this->assertSame(
            'App\\Extensions',
            $config->moduleNamespace,
            'The custom module namespace must be preserved.'
        );
    }

    /**
     * Verifies that custom generator configurations reject
     * invalid module directories.
     */
    #[DataProvider('invalidDirectoryProvider')]
    public function testRejectsInvalidModuleDirectory(
        string $directory,
        string $message,
    ): void {
        $this->expectException(InvalidGenerationArgumentException::class);
        $this->expectExceptionMessageIs($message);

        new GeneratorConfig(
            moduleDirectory: $directory,
            moduleNamespace: 'App\\Modules',
        );
    }

    /**
     * Verifies that default generator configurations reject
     * invalid project directories before resolving module paths.
     */
    #[DataProvider('invalidDirectoryProvider')]
    public function testRejectsInvalidProjectDirectory(
        string $directory,
        string $message,
    ): void {
        $this->expectException(InvalidGenerationArgumentException::class);
        $this->expectExceptionMessageIs($message);

        GeneratorConfig::defaults($directory);
    }

    /**
     * Verifies that custom generator configurations reject
     * invalid module namespaces during initialization.
     */
    #[DataProvider('invalidModuleNamespaceProvider')]
    public function testRejectsInvalidModuleNamespace(
        string $namespace,
        string $message,
    ): void {
        $this->expectException(InvalidGenerationArgumentException::class);
        $this->expectExceptionMessageIs($message);

        new GeneratorConfig(
            moduleDirectory: 'src/Modules',
            moduleNamespace: $namespace,
        );
    }

    /**
     * Provides invalid generation directories and their
     * expected validation messages.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidDirectoryProvider(): iterable
    {
        yield 'empty directory' => [
            '',
            'The base directory must not be empty.',
        ];

        yield 'whitespace-only directory' => [
            '   ',
            'The base directory must not be empty.',
        ];

        yield 'directory containing a null byte' => [
            "src/\0Modules",
            'The base directory must not contain null bytes.',
        ];

        yield 'PHP stream wrapper' => [
            'php://memory',
            'Stream wrappers are not supported.',
        ];

        yield 'remote stream wrapper' => [
            'https://example.com/modules',
            'Stream wrappers are not supported.',
        ];
    }

    /**
     * Provides application root directories using supported
     * Unix and Windows path conventions.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function projectDirectoryProvider(): iterable
    {
        yield 'Unix project directory' => [
            '/var/www/nomade-home',
            '/var/www/nomade-home/src/Modules',
        ];

        yield 'Unix project directory with trailing separator' => [
            '/var/www/nomade-home/',
            '/var/www/nomade-home/src/Modules',
        ];

        yield 'Windows project directory' => [
            'E:\\Lab\\NomadeHome',
            'E:/Lab/NomadeHome/src/Modules',
        ];

        yield 'Windows project directory with trailing separator' => [
            'E:\\Lab\\NomadeHome\\',
            'E:/Lab/NomadeHome/src/Modules',
        ];

        yield 'project directory containing spaces' => [
            '/var/www/Nomade Home',
            '/var/www/Nomade Home/src/Modules',
        ];
    }

    /**
     * Provides representative invalid module namespaces
     * for each namespace validation rule.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function invalidModuleNamespaceProvider(): iterable
    {
        yield 'empty namespace' => [
            '',
            'Namespace must not be empty.',
        ];

        yield 'empty namespace segment' => [
            'App\\\\Modules',
            'Namespace must not contain empty segments.',
        ];

        yield 'segment starting with a digit' => [
            'App\\2Modules',
            'Namespace segments must not start with a digit.',
        ];

        yield 'invalid namespace characters' => [
            'App\\My-Modules',
            'Namespace segments must contain only ASCII letters, digits and underscores.',
        ];
    }
}
