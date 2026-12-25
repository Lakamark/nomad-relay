<?php

declare(strict_types=1);

namespace App\Modules;

use App\Services\GreetingService;
use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[DiscoverControllers]
final class GreetingModule extends AbstractHttpModule
{
    public function __construct(
        private readonly GreetingService $greeting,
    ) {
    }

    #[Route('app.greeting.index', '/api/greeting', ['GET'])]
    public function index(Request $request): Response
    {
        return new Response(
            $this->greeting->greet('Alex'),
        );
    }
}
