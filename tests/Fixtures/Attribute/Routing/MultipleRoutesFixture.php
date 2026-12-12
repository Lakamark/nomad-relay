<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Attribute\Routing;

use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MultipleRoutesFixture
{
    #[Route('test.users.index', '/api/users', ['GET'])]
    public function index(Request $request): Response
    {
        return new Response('Users');
    }

    #[Route('test.users.store', '/api/users', ['POST'])]
    public function store(Request $request): Response
    {
        return new Response('Created', Response::HTTP_CREATED);
    }

    public function getDescription(): string
    {
        return 'User management';
    }
}
