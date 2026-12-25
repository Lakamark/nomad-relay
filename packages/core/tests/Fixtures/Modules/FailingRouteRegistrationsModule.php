<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules;

use LogicException;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RouteRegistrationsProviderInterface;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\RouteRegistration;

/**
 * Provides a module supporting ordinary routing while rejecting
 * diagnostic registration metadata requests.
 *
 * Used to verify that normal routing remains independent
 * of diagnostic metadata collection.
 */
final readonly class FailingRouteRegistrationsModule implements
    ModuleInterface,
    RouteRegistrationsProviderInterface
{
    /**
     * Receives the route exposed during normal routing.
     */
    public function __construct(
        private RouteDefinition $route,
    ) {
    }

    /**
     * Initializes the test module.
     */
    public function load(): void
    {
    }

    /**
     * Provides the route available during normal routing.
     *
     * @return iterable<RouteDefinition>
     */
    public function routes(): iterable
    {
        yield $this->route;
    }

    /**
     * Rejects diagnostic registration metadata requests.
     *
     * @return iterable<RouteRegistration>
     *
     * @throws LogicException
     */
    public function registrations(): iterable
    {
        throw new LogicException(
            'Diagnostic metadata must not be requested during normal routing.',
        );
    }
}
