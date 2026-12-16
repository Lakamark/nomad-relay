<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class VariadicRequestRouteFixture
{
    #[Route('test.variadic-request', '/status', ['GET'])]
    public function endpoint(Request ...$requests): Response
    {
        return new Response();
    }
}
