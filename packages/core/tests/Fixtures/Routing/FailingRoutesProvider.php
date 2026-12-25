<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Routing;

use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Routing\RouteDefinition;
use Throwable;

/**
 * Simulates a failure during route collection.
 *
 * Allows tests to verify exception propagation while
 * preserving the original exception instance.
 */
final readonly class FailingRoutesProvider implements RoutesProviderInterface
{
    /**
     * Receives the exception raised during route collection.
     */
    public function __construct(
        private Throwable $exception,
    ) {
    }

    /**
     * Simulates a route collection failure.
     *
     * @return iterable<RouteDefinition>
     *
     * @throws Throwable
     */
    public function routes(): iterable
    {
        throw $this->exception;
    }
}
