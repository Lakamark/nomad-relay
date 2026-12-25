<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Testing;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides an HTTP module with an application-defined dependency.
 */
final class WeatherModule extends AbstractHttpModule
{
    /**
     * Creates the module with its weather service.
     */
    public function __construct(
        private readonly WeatherService $weather,
    ) {
    }

    /**
     * Returns the location supplied by the injected service.
     */
    #[Route('weather.index', '/api/weather', ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([
            'location' => $this->weather->location(),
        ]);
    }
}
