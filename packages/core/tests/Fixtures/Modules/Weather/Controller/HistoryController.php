<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Weather\Controller;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a secondary attributed controller for
 * controller discovery and routing integration tests.
 */
final class HistoryController
{
    /**
     * Returns the weather history endpoint response.
     */
    #[Route(
        name: 'weather.history.index',
        path: '/api/weather/history',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([]);
    }
}
