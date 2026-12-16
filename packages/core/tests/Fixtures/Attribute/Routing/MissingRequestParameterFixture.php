<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

final class MissingRequestParameterFixture
{
    #[Route('test.missing-request', '/status', ['GET'])]
    public function endpoint(): Response
    {
        return new Response();
    }
}
