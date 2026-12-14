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
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ApplicationAssertionTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

#[CoversNothing]
final class ApplicationIntegrationTest extends TestBase
{
    use ApplicationAssertionTrait;
    use HttpAssertionTrait;

    public function testHandlesRequestThroughCompleteApplication(): void
    {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $application = $this->createApplication(
            $kernel,
            new Router([$module]),
        );

        $request = $this->tools->createRequest(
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

        $this->assertHttpResponse($response, 200, 'OK');

        $this->assertResponseHasRequestId($response);
    }

    public function testHandlesMultipleRequestsAfterExplicitBoot(): void
    {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $application = $this->createApplication(
            $kernel,
            new Router([$module]),
        );

        $application->boot();

        $firstResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $secondResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $this->assertHttpResponse($firstResponse, 200, 'OK');
        $this->assertHttpResponse($secondResponse, 200, 'OK');

        $this->assertNotSame(
            $firstResponse->getHeaderLine(RequestIdMiddleware::HEADER),
            $secondResponse->getHeaderLine(RequestIdMiddleware::HEADER),
        );
    }

    public function testHandlesRequestIdentifierFailureBeforeKernelBoot(): void
    {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $application = $this->createApplication(
            $kernel,
            new Router([$module]),
        );

        $request = $this->createMock(ServerRequestInterface::class);

        $request
            ->expects($this->once())
            ->method('withAttribute')
            ->willThrowException(
                new RuntimeException('Unable to assign request identifier.'),
            );

        $request
            ->expects($this->once())
            ->method('getAttribute')
            ->willReturn(null);

        $this->assertSame(
            KernelState::Pending,
            $kernel->state(),
        );

        $response = $application->handle($request);

        $this->assertJsonResponse(
            $response,
            500,
            '{"error":"Internal server error"}',
        );

        $this->assertResponseHasNoRequestId($response);

        $this->assertSame(
            KernelState::Pending,
            $kernel->state(),
        );
    }

    public function testRemainsOperationalAfterDownstreamFailure(): void
    {
        $module = new AttributedHttpModule();

        $kernel = new Kernel(new ModuleLoader([$module]));

        $application = $this->createApplication(
            $kernel,
            new Router([$module]),
        );

        $request = $this->createMock(ServerRequestInterface::class);

        $request
            ->expects($this->once())
            ->method('withAttribute')
            ->willReturnSelf();

        $request
            ->method('getAttribute')
            ->willReturn(null);

        $request
            ->expects($this->once())
            ->method('getMethod')
            ->willThrowException(
                new RuntimeException('Unable to read request method.'),
            );

        $response = $application->handle($request);

        $this->assertJsonResponse(
            $response,
            500,
            '{"error":"Internal server error"}',
        );

        $this->assertResponseHasRequestId($response);

        $this->assertSame(
            KernelState::Booted,
            $kernel->state(),
        );

        $nextResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $this->assertHttpResponse($nextResponse, 200, 'OK');

        $this->assertSame(
            KernelState::Booted,
            $kernel->state(),
        );
    }

    /**
     * Creates an application with the standard HTTP middleware chain.
     *
     * Assembles the application directly without relying on the
     * production application factory.
     *
     * The provided kernel is shared between the application and the
     * kernel boot middleware to ensure consistent lifecycle management.
     *
     * HTTP message factories are obtained from the test tools.
     *
     * The kernel is not booted during application construction.
     *
     * @param Kernel $kernel Application kernel.
     * @param Router $router Router responsible for request dispatching.
     *
     * @return Application Fully assembled application.
     */
    private function createApplication(
        Kernel $kernel,
        Router $router,
    ): Application {
        $factory = $this->tools->httpFactory();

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
                new ErrorMiddleware($factory),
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
