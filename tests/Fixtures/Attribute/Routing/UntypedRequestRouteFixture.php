<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

final class UntypedRequestRouteFixture
{
    /**
     * @param mixed $request
     */
    #[Route('test.untyped-request', '/status', ['GET'])]
    public function endpoint($request): Response
    {
        return new Response();
    }
}
