<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Generator;

use Symfony\Component\Filesystem\Path;

/** Resolves the same module directory for generation and existence checks. */
final class GenerationPath
{
    /** Normalize absolute Windows drive paths even when previewing on Unix. */
    public static function moduleDirectory(string $root, string $module): string
    {
        if (preg_match('~^[A-Za-z]:[\\\\/]~', $root) === 1) {
            $root = str_replace('\\', '/', $root);
        }

        return Path::join($root, $module);
    }
}
