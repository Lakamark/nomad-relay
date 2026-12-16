<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class UntypedReturnRouteFixture
{
    /**
     * @return Response
     */
    #[Route('test.untyped-return', '/status', ['GET'])]
    public function endpoint(Request $request)
    {
        return new Response();
    }
}
