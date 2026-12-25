<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Testing\Climate\Controller;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\WeatherService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides forecast data through a discovered HTTP controller.
 */
final readonly class ForecastController
{
    /**
     * Creates a controller with the configured weather service.
     */
    public function __construct(
        private WeatherService $weather,
    ) {
    }

    /**
     * Returns the configured forecast location.
     */
    #[Route('climate.forecast', '/api/climate/forecast', ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([
            'location' => $this->weather->location(),
        ]);
    }
}
