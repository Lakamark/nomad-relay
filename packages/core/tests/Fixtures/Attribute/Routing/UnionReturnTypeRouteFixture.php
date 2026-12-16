<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

final class UnionReturnTypeRouteFixture
{
    #[Route('test.union-return', '/status', ['GET'])]
    public function endpoint(Request $request): JsonResponse|RedirectResponse
    {
        return $request->query->has('redirect')
            ? new RedirectResponse('/')
            : new JsonResponse(['status' => 'ok']);
    }
}
