<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Configuration;

use NomadRelay\Toolkit\Configuration\GeneratorConfig;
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
}
