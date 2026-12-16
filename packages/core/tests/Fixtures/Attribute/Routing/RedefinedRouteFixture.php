<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RedefinedRouteFixture extends ParentRouteFixture
{
    #[Route('test.redefined', '/redefined', ['POST'])]
    public function endpoint(Request $request): Response
    {
        return new Response('Redefined route');
    }
}
