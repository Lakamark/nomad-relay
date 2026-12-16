<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Routing;

use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Routing\Router;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class HttpModuleIntegrationTest extends TestCase
{
    public function testHandlesRequestThroughAttributedHttpModule(): void
    {
        $module = new AttributedHttpModule('Module is running');

        $module->load();

        $router = new Router([$module]);

        $response = $router->handle(
            Request::create('/api/status'),
        );

        $this->assertSame(
            Response::HTTP_OK,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'Module is running',
            $response->getContent(),
        );
    }
}
