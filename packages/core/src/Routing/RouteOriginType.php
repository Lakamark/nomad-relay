<?php

declare(strict_types=1);

namespace NomadRelay\Routing;

/**
 * Identifies the registration source of a route.
 */
enum RouteOriginType: string
{
    /**
     * A route registered directly by the application.
     */
    case Application = 'application';

    /**
     * A route provided directly by a registered module.
     */
    case Module = 'module';

    /**
     * A route declared by an automatically discovered controller.
     */
    case Controller = 'controller';
}
