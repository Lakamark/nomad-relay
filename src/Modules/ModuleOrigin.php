<?php

declare(strict_types=1);

namespace NomadRelay\Modules;

/**
 * Identifies the origin of a registered module.
 *
 * Distinguishes modules distributed with NomadRelay Core
 * from modules provided by external developers or applications.
 */
enum ModuleOrigin: string
{
    /**
     * A module distributed as part of NomadRelay Core.
     */
    case BuiltIn = 'built-in';

    /**
     * A module provided independently of NomadRelay Core.
     */
    case Community = 'community';
}
