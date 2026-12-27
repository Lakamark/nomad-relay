<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

/**
 * Defines the supported application environments.
 */
enum Environment: string
{
    /** Local development on a developer's machine. */
    case Local = 'local';

    /** Shared development environment. */
    case Development = 'development';

    /** Automated testing environment. */
    case Testing = 'testing';

    /** Pre-production environment. */
    case Staging = 'staging';

    /** Production environment. */
    case Production = 'production';
}
