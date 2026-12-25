<?php

declare(strict_types=1);

namespace App\Modules\Controller;

use App\Services\GreetingService;
use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a welcome endpoint through controller discovery.
 */
final readonly class WelcomeController
{
    public function __construct(
        private GreetingService $greeting,
    ) {
    }

    /**
     * Returns a personalized welcome message.
     */
    #[Route(
        name: 'app.greeting.welcome',
        path: '/api/greeting/welcome',
        methods: ['GET'],
    )]
    public function index(Request $request): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->greeting->greet('Lily'),
        ]);
    }
}
