<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator;

use Symfony\Component\Filesystem\Path;

/**
 * Resolves filesystem paths consistently across supported
 * generator environments.
 */
final class GenerationPath
{
    /**
     * Join a base directory and its relative path segments.
     *
     * Windows drive paths are normalized independently of
     * the operating system executing the generator.
     */
    public static function join(
        string $root,
        string ...$segments,
    ): string {
        if (preg_match('~^[A-Za-z]:[\\\\/]~', $root) === 1) {
            $root = str_replace('\\', '/', $root);
        }

        return Path::join($root, ...$segments);
    }

    /**
     * Resolve a module directory for generation and
     * destination existence checks.
     */
    public static function moduleDirectory(
        string $root,
        string $module,
    ): string {
        return self::join($root, $module);
    }
}
