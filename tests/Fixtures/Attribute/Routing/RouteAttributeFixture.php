<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RouteAttributeFixture
{
    #[Route(
        name: 'test.status',
        path: '/api/status',
        methods: ['GET'],
    )]
    public function status(Request $request): Response
    {
        return new Response('OK');
    }
}
