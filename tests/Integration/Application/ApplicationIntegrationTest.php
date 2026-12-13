<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Application;

use NomadRelay\Application\Application;
use NomadRelay\Http\HttpPipeline;
use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\KernelBootMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Http\RouterRequestHandler;
use NomadRelay\Kernel;
use NomadRelay\Kernel\KernelState;
use NomadRelay\Modules\ModuleLoader;
use NomadRelay\Routing\Router;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

#[CoversNothing]
final class ApplicationIntegrationTest extends TestCase
{
    public function testHandlesRequestThroughCompleteApplication(): void
    {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $router = new Router([$module]);

        $factory = new Psr17Factory();

        $handler = new RouterRequestHandler(
            $router,
            new HttpFoundationFactory(),
            new PsrHttpFactory(
                $factory,
                $factory,
                $factory,
                $factory,
            ),
        );

        $pipeline = new HttpPipeline(
            $handler,
            [
                new RequestIdMiddleware(),
                new ErrorMiddleware($factory),
                new KernelBootMiddleware($kernel),
            ],
        );

        $application = $this->createApplication(
            $kernel,
            $router,
            $factory,
        );

        $request = $factory->createServerRequest(
            'GET',
            '/api/status',
        );

        $this->assertSame(
            KernelState::Pending,
            $kernel->state(),
        );

        $response = $application->handle($request);

        $this->assertSame(
            KernelState::Booted,
            $kernel->state(),
        );

        $this->assertSame(
            200,
            $response->getStatusCode(),
        );

        $this->assertSame(
            'OK',
            (string) $response->getBody(),
        );

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $response->getHeaderLine(RequestIdMiddleware::HEADER),
        );
    }

    public function testHandlesMultipleRequestsAfterExplicitBoot(): void
    {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $router = new Router([$module]);

        $factory = new Psr17Factory();

        $handler = new RouterRequestHandler(
            $router,
            new HttpFoundationFactory(),
            new PsrHttpFactory(
                $factory,
                $factory,
                $factory,
                $factory,
            ),
        );

        $pipeline = new HttpPipeline(
            $handler,
            [
                new RequestIdMiddleware(),
                new ErrorMiddleware($factory),
                new KernelBootMiddleware($kernel),
            ],
        );

        $application = $this->createApplication(
            $kernel,
            $router,
            $factory,
        );

        $application->boot();

        $firstResponse = $application->handle(
            $factory->createServerRequest('GET', '/api/status'),
        );

        $secondResponse = $application->handle(
            $factory->createServerRequest('GET', '/api/status'),
        );

        $this->assertSame(200, $firstResponse->getStatusCode());
        $this->assertSame(200, $secondResponse->getStatusCode());

        $this->assertSame('OK', (string) $firstResponse->getBody());
        $this->assertSame('OK', (string) $secondResponse->getBody());

        $this->assertNotSame(
            $firstResponse->getHeaderLine(RequestIdMiddleware::HEADER),
            $secondResponse->getHeaderLine(RequestIdMiddleware::HEADER),
        );
    }

    /**
     * Creates an application with the standard HTTP middleware chain.
     *
     * The provided kernel is shared between the application and the
     * kernel boot middleware to ensure consistent lifecycle management.
     *
     * @param Kernel $kernel Application kernel.
     * @param Router $router Router responsible for request dispatching.
     * @param Psr17Factory $factory Shared HTTP message factory.
     *
     * @return Application Fully assembled application.
     */
    private function createApplication(
        Kernel $kernel,
        Router $router,
        Psr17Factory $factory,
    ): Application {
        $handler = new RouterRequestHandler(
            $router,
            new HttpFoundationFactory(),
            new PsrHttpFactory(
                $factory,
                $factory,
                $factory,
                $factory,
            ),
        );

        $pipeline = new HttpPipeline(
            $handler,
            [
                new RequestIdMiddleware(),
                new ErrorMiddleware($factory),
                new KernelBootMiddleware($kernel),
            ],
        );

        return new Application(
            $kernel,
            $pipeline,
        );
    }
}
