<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class NullableReturnTypeRouteFixture
{
    #[Route('test.nullable-return', '/status', ['GET'])]
    public function endpoint(Request $request): ?Response
    {
        return $request->query->has('empty')
            ? null
            : new Response();
    }
}
