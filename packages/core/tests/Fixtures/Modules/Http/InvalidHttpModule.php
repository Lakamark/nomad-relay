<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Http;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class InvalidHttpModule extends AbstractHttpModule
{
    #[Route('test.invalid', '/api/invalid', ['GET'])]
    public static function endpoint(Request $request): Response
    {
        return new Response('Invalid handler');
    }
}
