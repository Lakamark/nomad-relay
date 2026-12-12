<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class PrivateRouteFixture
{
    // @phpstan-ignore method.unused (Intentionally invalid route handler fixture.)
    #[Route('test.private', '/private', ['GET'])]
    private function endpoint(Request $request): Response
    {
        return new Response();
    }
}
