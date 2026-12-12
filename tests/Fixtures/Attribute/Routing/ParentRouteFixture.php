<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class ParentRouteFixture
{
    #[Route('test.inherited', '/inherited', ['GET'])]
    public function endpoint(Request $request): Response
    {
        return new Response('Inherited route');
    }
}
