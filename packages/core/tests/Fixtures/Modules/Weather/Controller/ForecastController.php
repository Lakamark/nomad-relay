<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Weather\Controller;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides an attributed controller for discovery tests.
 */
final class ForecastController
{
    /**
     * Returns the forecast endpoint response.
     */
    #[Route(
        name: 'weather.forecast.index',
        path: '/api/weather/forecast',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([]);
    }
}
