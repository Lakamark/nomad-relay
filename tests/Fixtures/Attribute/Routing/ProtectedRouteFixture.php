<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectedRouteFixture
{
    #[Route('test.protected', '/protected', ['GET'])]
    protected function endpoint(Request $request): Response
    {
        return new Response();
    }
}
