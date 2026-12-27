<?php

declare(strict_types=1);

namespace App\Modules\BuiltIn;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Routing\RouteDefinition;
use Symfony\Component\HttpFoundation\JsonResponse;

/** Report HTTP availability without querying external services. */
final class StatusModule implements ModuleInterface, RoutesProviderInterface
{
    /** The status route needs no boot-time services. */
    public function load(): void
    {
    }

    /**
     * Preserve the original Skeleton status endpoint and route name.
     *
     * @return iterable<RouteDefinition>
     */
    public function routes(): iterable
    {
        yield new RouteDefinition(
            name: 'app.status',
            path: '/api/status',
            methods: ['GET'],
            handler: static fn (): JsonResponse => new JsonResponse(['status' => 'ok']),
        );
    }
}
