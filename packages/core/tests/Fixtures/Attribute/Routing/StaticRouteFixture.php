<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class StaticRouteFixture
{
    #[Route('test.static', '/static', ['GET'])]
    public static function endpoint(Request $request): Response
    {
        return new Response();
    }
}
