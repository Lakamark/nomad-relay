<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Http;

use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class StatefulHttpModule extends AbstractHttpModule
{
    private int $loadCount = 0;

    public function load(): void
    {
        ++$this->loadCount;
    }

    public function loadCount(): int
    {
        return $this->loadCount;
    }

    #[Route('test.lifecycle', '/api/lifecycle', ['GET'])]
    public function status(Request $request): Response
    {
        return new Response((string) $this->loadCount);
    }
}
