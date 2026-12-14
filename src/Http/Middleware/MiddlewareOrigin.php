<?php

declare(strict_types=1);

namespace NomadRelay\Http\Middleware;

/**
 * Identifies the origin of a middleware definition.
 *
 * Distinguishes middleware distributed with NomadRelay Core
 * from middleware provided by external developers or applications.
 *
 * The origin is descriptive metadata and does not establish
 * a security or trust boundary.
 */
enum MiddlewareOrigin: string
{
    /**
     * Middleware distributed as part of NomadRelay Core.
     */
    case BuiltIn = 'built-in';

    /**
     * Middleware provided independently of NomadRelay Core.
     */
    case Community = 'community';
}
