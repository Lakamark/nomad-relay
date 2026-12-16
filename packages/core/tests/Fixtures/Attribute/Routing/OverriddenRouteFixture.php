<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class OverriddenRouteFixture extends ParentRouteFixture
{
    public function endpoint(Request $request): Response
    {
        return new Response('Overridden endpoint');
    }
}
