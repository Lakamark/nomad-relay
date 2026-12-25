<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Climate\Controller;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides conflicting routes for diagnostic integration tests.
 */
final class ClimateController
{
    /**
     * Conflicts with the Weather forecast endpoint.
     */
    #[Route(
        name: 'climate.forecast.index',
        path: '/api/weather/forecast',
        methods: ['GET'],
    )]
    public function forecast(Request $request): JsonResponse
    {
        return new JsonResponse([]);
    }
}
