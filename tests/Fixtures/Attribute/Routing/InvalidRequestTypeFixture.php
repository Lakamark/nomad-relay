<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

final class InvalidRequestTypeFixture
{
    #[Route('test.invalid-request', '/status', ['GET'])]
    public function endpoint(string $request): Response
    {
        return new Response($request);
    }
}
