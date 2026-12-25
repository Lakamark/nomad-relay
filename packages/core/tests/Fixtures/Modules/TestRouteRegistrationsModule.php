<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RouteRegistrationsProviderInterface;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\RouteRegistration;

/**
 * Provides a community module exposing explicit route
 * registration metadata for diagnostic tests.
 */
final readonly class TestRouteRegistrationsModule implements
    ModuleInterface,
    RouteRegistrationsProviderInterface
{
    /**
     * @param list<RouteRegistration> $registrations
     */
    public function __construct(
        private array $registrations,
    ) {
    }

    /**
     * Initializes the test module.
     */
    public function load(): void
    {
    }

    /**
     * Returns the original route definitions.
     *
     * @return iterable<RouteDefinition>
     */
    public function routes(): iterable
    {
        foreach ($this->registrations as $registration) {
            yield $registration->definition;
        }
    }

    /**
     * Returns registrations with their original metadata.
     *
     * @return iterable<RouteRegistration>
     */
    public function registrations(): iterable
    {
        yield from $this->registrations;
    }
}
