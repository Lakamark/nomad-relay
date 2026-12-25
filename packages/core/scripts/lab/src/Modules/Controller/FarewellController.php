<?php

declare(strict_types=1);

namespace App\Modules\Controller;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a farewell endpoint through controller discovery.
 */
final readonly class FarewellController
{
    /**
     * Returns a farewell message.
     */
    #[Route(
        name: 'app.greeting.farewell',
        path: '/api/greeting/farewell',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([
            'message' => 'Goodbye Lily!',
        ]);
    }
}
