<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Routing\RouteDefinition;

/**
 * Provides configurable route definitions for routing tests.
 */
final readonly class TestRoutingModule implements
    ModuleInterface,
    RoutesProviderInterface
{
    /**
     * @param list<RouteDefinition> $definitions
     */
    public function __construct(
        private array $definitions = [],
    ) {
    }

    public function load(): void
    {
    }

    /**
     * @return iterable<RouteDefinition>
     */
    public function routes(): iterable
    {
        yield from $this->definitions;
    }
}
