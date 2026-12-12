<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Http;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class AttributedHttpModule extends AbstractHttpModule
{
    public function __construct(
        private readonly string $message = 'OK',
    ) {
    }

    #[Route('test.status', '/api/status', ['GET'])]
    public function status(Request $request): Response
    {
        return new Response($this->message);
    }
}
