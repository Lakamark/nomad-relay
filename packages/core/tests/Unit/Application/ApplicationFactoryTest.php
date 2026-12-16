<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Exception\Http\InvalidMiddlewareDefinitionException;
use NomadRelay\Http\Middleware\MiddlewareOrigin;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Fixtures\Modules\Http\StatefulHttpModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ApplicationAssertionTrait;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use NomadRelay\Tests\Support\Trait\MiddlewareMockTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Stringable;

#[CoversClass(ApplicationFactory::class)]
final class ApplicationFactoryTest extends TestBase
{
    use ApplicationAssertionTrait;
    use ContainerMockTrait;
    use HttpAssertionTrait;
    use MiddlewareMockTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testCreatesApplicationWithEmptyModuleRegistry(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(new ModuleRegistry());

        $application->boot();

        $response = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $this->assertJsonResponse($response, 404, '{"error":"Not found"}');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testResolvesEnabledHttpModuleOnlyOnce(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.status',
                moduleClass: AttributedHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new AttributedHttpModule('Resolved module');

        $container = $this->createSingleServiceContainer(
            AttributedHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create($registry);

        $application->boot();

        $response = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $this->assertHttpResponse($response, 200, 'Resolved module');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSharesModuleInstanceBetweenKernelAndRouter(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new StatefulHttpModule();

        $container = $this->createSingleServiceContainer(
            StatefulHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create($registry);

        $this->assertSame(0, $module->loadCount());

        $application->boot();

        $this->assertSame(1, $module->loadCount());

        $response = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($response, 200, '1');

        $this->assertSame(1, $module->loadCount());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testAutomaticallyBootsKernelOnFirstRequest(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new StatefulHttpModule();

        $container = $this->createSingleServiceContainer(
            StatefulHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create($registry);

        $this->assertSame(0, $module->loadCount());

        $firstResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($firstResponse, 200, '1');

        $this->assertSame(1, $module->loadCount());

        $secondResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($secondResponse, 200, '1');

        $this->assertSame(1, $module->loadCount());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSupportsApplicationRoutes(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $route = $this->tools->createStaticRoute(
            name: 'application.home',
            path: '/',
            body: 'Application home',
        );

        $application = $factory->create(
            registry: new ModuleRegistry(),
            applicationRoutes: [$route],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/'),
        );

        $this->assertHttpResponse($response, 200, 'Application home');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSupportsApplicationAndModuleRoutesTogether(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.status',
                moduleClass: AttributedHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $module = new AttributedHttpModule('Module status');

        $container = $this->createSingleServiceContainer(
            AttributedHttpModule::class,
            $module,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $route = $this->tools->createStaticRoute(
            name: 'application.home',
            path: '/',
            body: 'Application home',
        );

        $application = $factory->create(
            registry: $registry,
            applicationRoutes: [$route],
        );

        $homeResponse = $application->handle(
            $this->tools->createRequest('GET', '/'),
        );

        $statusResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $this->assertHttpResponse($homeResponse, 200, 'Application home');

        $this->assertHttpResponse($statusResponse, 200, 'Module status');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGeneratesUniqueRequestIdentifiers(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(new ModuleRegistry());

        $firstResponse = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $secondResponse = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $firstRequestId = $firstResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $secondRequestId = $secondResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertSame(404, $firstResponse->getStatusCode());
        $this->assertSame(404, $secondResponse->getStatusCode());

        $this->assertValidRequestId($firstRequestId);

        $this->assertValidRequestId($secondRequestId);

        $this->assertNotSame(
            $firstRequestId,
            $secondRequestId,
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testHandlesUnexpectedRouteFailure(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $route = $this->tools->createFailingRoute(
            name: 'application.failure',
            path: '/failure',
            cause: new RuntimeException('Unexpected route failure.'),
        );

        $application = $factory->create(
            registry: new ModuleRegistry(),
            applicationRoutes: [$route],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/failure'),
        );

        $this->assertJsonResponse($response, 500, '{"error":"Internal server error"}');

        $this->assertResponseHasRequestId($response);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testHandlesRequestIdentifierFailure(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(new ModuleRegistry());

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

        $response = $application->handle($request);

        $this->assertJsonResponse($response, 500, '{"error":"Internal server error"}');

        $this->assertResponseHasNoRequestId($response);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testReportsDownstreamFailureWithRequestIdentifier(): void
    {
        $container = $this->createUnusedContainer();

        $cause = new RuntimeException('Unexpected route failure.');

        $loggedContext = [];

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->willReturnCallback(
                static function (
                    string|Stringable $message,
                    array $context,
                ) use (&$loggedContext): void {
                    $loggedContext = $context;
                },
            );

        $factory = $this->tools->createApplicationFactory(
            $container,
            logger: $logger,
        );

        $route = $this->tools->createFailingRoute(
            name: 'application.failure',
            path: '/failure',
            cause: $cause,
        );

        $application = $factory->create(
            registry: new ModuleRegistry(),
            applicationRoutes: [$route],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/failure'),
        );

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertSame(500, $response->getStatusCode());

        $this->assertValidRequestId($requestId);

        $this->assertSame(
            [
                'exception' => $cause,
                'request_id' => $requestId,
            ],
            $loggedContext,
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testReportsRequestIdentifierFailureWithoutCorrelation(): void
    {
        $container = $this->createUnusedContainer();

        $cause = new RuntimeException(
            'Unable to assign request identifier.',
        );

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->with(
                'Unexpected failure while handling an HTTP request.',
                [
                    'exception' => $cause,
                ],
            );

        $factory = $this->tools->createApplicationFactory(
            $container,
            logger: $logger,
        );

        $application = $factory->create(new ModuleRegistry());

        $request = $this->createMock(ServerRequestInterface::class);

        $request
            ->expects($this->once())
            ->method('withAttribute')
            ->willThrowException($cause);

        $request
            ->expects($this->once())
            ->method('getAttribute')
            ->willReturn(null);

        $response = $application->handle($request);

        $this->assertSame(500, $response->getStatusCode());

        $this->assertResponseHasNoRequestId($response);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSupportsCommunityMiddleware(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface {
                    return $handler
                        ->handle($request)
                        ->withHeader('X-Community-Middleware', 'executed');
                },
            );

        $definition = $this->tools->createMiddlewareDefinition(
            'lakamark.custom',
            $middleware,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [$definition],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $this->assertSame(404, $response->getStatusCode());

        $this->assertSame(
            'executed',
            $response->getHeaderLine('X-Community-Middleware'),
        );

        $this->assertResponseHasRequestId($response);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testPreservesCommunityMiddlewareExecutionOrder(): void
    {
        $module = new StatefulHttpModule();

        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $container = $this->createSingleServiceContainer(
            StatefulHttpModule::class,
            $module,
        );

        $executionOrder = [];
        $loadCountAtMiddleware = null;
        $requestId = null;

        $first = $this->createMock(MiddlewareInterface::class);

        $first
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ) use (
                    &$executionOrder,
                    &$loadCountAtMiddleware,
                    &$requestId,
                    $module,
                ): ResponseInterface {
                    $executionOrder[] = 'first.before';

                    $loadCountAtMiddleware = $module->loadCount();

                    $requestId = $request->getAttribute(
                        RequestIdMiddleware::ATTRIBUTE,
                    );

                    $response = $handler->handle($request);

                    $executionOrder[] = 'first.after';

                    return $response;
                },
            );

        $second = $this->createMock(MiddlewareInterface::class);

        $second
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ) use (&$executionOrder): ResponseInterface {
                    $executionOrder[] = 'second.before';

                    $response = $handler->handle($request);

                    $executionOrder[] = 'second.after';

                    return $response;
                },
            );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(
            registry: $registry,
            middlewares: [
                $this->tools->createMiddlewareDefinition(
                    'lakamark.first',
                    $first,
                ),
                $this->tools->createMiddlewareDefinition(
                    'lakamark.second',
                    $second,
                ),
            ],
        );

        $this->assertSame(0, $module->loadCount());

        $response = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($response, 200, '1');
        $this->assertSame(1, $loadCountAtMiddleware);
        $this->assertIsString($requestId);
        $this->assertValidRequestId($requestId);

        $this->assertSame(
            [
                'first.before',
                'second.before',
                'second.after',
                'first.after',
            ],
            $executionOrder,
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsExternallyProvidedBuiltInMiddleware(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $definition = $this->tools->createMiddlewareDefinition(
            'nomadrelay.custom',
            $middleware,
            MiddlewareOrigin::BuiltIn,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware "nomadrelay.custom" must have a Community origin.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [$definition],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsDuplicateMiddlewareIdentifiers(): void
    {
        $container = $this->createUnusedContainer();

        $first = $this->createUnusedMiddleware();
        $second = $this->createUnusedMiddleware();

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware identifier "lakamark.custom" is already registered.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [
                $this->tools->createMiddlewareDefinition(
                    'lakamark.custom',
                    $first,
                ),
                $this->tools->createMiddlewareDefinition(
                    'lakamark.custom',
                    $second,
                ),
            ],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsAssociativeMiddlewareCollection(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $definition = $this->tools->createMiddlewareDefinition(
            'lakamark.custom',
            $middleware,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware definitions must be provided as a list.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [
                'custom' => $definition,
            ],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsInvalidMiddlewareDefinitionType(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware definition at index 0 must be an instance of MiddlewareDefinition.',
        );

        $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [$middleware],
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testRejectsInvalidMiddlewareBeforeResolvingModules(): void
    {
        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $container = $this->createUnusedContainer();

        $middleware = $this->createUnusedMiddleware();

        $definition = $this->tools->createMiddlewareDefinition(
            'nomadrelay.custom',
            $middleware,
            MiddlewareOrigin::BuiltIn,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $this->expectException(
            InvalidMiddlewareDefinitionException::class,
        );

        $this->expectExceptionMessageIs(
            'Middleware "nomadrelay.custom" must have a Community origin.',
        );

        $factory->create(
            registry: $registry,
            middlewares: [$definition],
        );
    }
}
