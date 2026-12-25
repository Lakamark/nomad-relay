<?php

declare(strict_types=1);

namespace NomadRelay\Contracts\Routing;

use NomadRelay\Routing\RouteRegistration;

/**
 * Provides route definitions with registration origin metadata.
 *
 * Implementations expose enriched registrations for diagnostic
 * inspection while preserving the standard routing contract.
 *
 * Registrations must correspond to the routes returned by routes()
 * and preserve their registration order.
 */
interface RouteRegistrationsProviderInterface extends RoutesProviderInterface
{
    /**
     * Returns route registrations with their associated origins.
     *
     * Implementations must support repeated calls without
     * accumulating duplicate registrations.
     *
     * @return iterable<RouteRegistration>
     */
    public function registrations(): iterable;
}
