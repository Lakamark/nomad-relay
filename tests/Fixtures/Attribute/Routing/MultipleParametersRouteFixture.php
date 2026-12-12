<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MultipleParametersRouteFixture
{
    #[Route('test.users.show', '/api/users/{id}', ['GET'])]
    public function endpoint(Request $request, int $id = 0): Response
    {
        return new Response((string) $id);
    }
}
