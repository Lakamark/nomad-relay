<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class JsonResponseRouteFixture
{
    #[Route('test.json', '/api/status', ['GET'])]
    public function endpoint(Request $request): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }
}
