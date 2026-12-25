<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Weather\Controller;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final readonly class HistoryController
{
    public function __construct(
        private WeatherService $weatherService,
    ) {
    }

    public function weatherService(): WeatherService
    {
        return $this->weatherService;
    }

    #[Route(
        name: 'weather.history.index',
        path: '/api/weather/history',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([
            'location' => $this->weatherService->location,
        ]);
    }
}
