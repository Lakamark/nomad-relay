<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;

final class InvalidReturnTypeRouteFixture
{
    #[Route('test.invalid-return', '/status', ['GET'])]
    public function endpoint(Request $request): string
    {
        return 'OK';
    }
}
