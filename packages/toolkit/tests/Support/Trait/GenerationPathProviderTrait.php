<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support\Trait;

/**
 * Provides reusable directory formats for generation context tests.
 *
 * Covers Windows, Unix and relative paths independently
 * of the underlying filesystem.
 */
trait GenerationPathProviderTrait
{
    /**
     * Provides input directories and their expected normalized paths.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function baseDirectoryProvider(): iterable
    {
        yield 'relative directory' => [
            'src/Modules',
            'src/Modules',
        ];

        yield 'absolute Unix directory' => [
            '/var/www/src/Modules',
            '/var/www/src/Modules',
        ];

        yield 'absolute Windows directory' => [
            'C:\\Projects\\App\\Modules',
            'C:/Projects/App/Modules',
        ];

        yield 'trailing separator' => [
            'src/Modules/',
            'src/Modules',
        ];

        yield 'directory containing spaces' => [
            'My Project/src/Modules',
            'My Project/src/Modules',
        ];
    }
}
