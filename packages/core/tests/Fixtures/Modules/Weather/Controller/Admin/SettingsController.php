<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Weather\Controller\Admin;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a nested controller that must be excluded
 * from non-recursive controller discovery.
 */
final class SettingsController
{
    /**
     * Returns the administration settings response.
     */
    #[Route(
        name: 'weather.admin.settings.index',
        path: '/api/weather/admin/settings',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([]);
    }
}
