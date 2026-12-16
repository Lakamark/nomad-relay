<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Routing\RouteDefinition;

final readonly class AnotherRoutingModule implements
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

    public function routes(): iterable
    {
        yield from $this->definitions;
    }
}
