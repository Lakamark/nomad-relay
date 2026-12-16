<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support;

use Exception;
use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Exception\Http\InvalidMiddlewareDefinitionException;
use NomadRelay\Http\Middleware\MiddlewareDefinition;
use NomadRelay\Http\Middleware\MiddlewareOrigin;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Fixtures\Application\ApplicationFactoryFixture;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Assert;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Provides reusable construction tools for NomadRelay tests.
 *
 * Centralizes the creation of HTTP messages, application factories,
 * applications, module registries, route definitions, and middleware
 * definitions.
 *
 * Each instance owns its HTTP factory and application factory fixture.
 * No shared global state is introduced by this class.
 *
 * These tools are intended to reduce repetitive test preparation
 * without hiding the behavior being tested.
 *
 * This class is intended exclusively for testing purposes.
 */
final readonly class TestTools
{
    /**
     * Factory used to create PSR-7 HTTP messages.
     */
    private Psr17Factory $httpFactory;

    /**
     * Fixture responsible for constructing application factories.
     */
    private ApplicationFactoryFixture $applicationFactory;

    /**
     * Provides construction tools for console tests.
     */
    private ConsoleTools $consoleTools;

    /**
     * Provides filesystem tools for tests.
     */
    private FilesystemTools $filesystemTools;

    /**
     * Provides construction tools for Twig tests.
     */
    private TwigTools $twigTools;

    /**
     * Initializes the shared construction tools.
     *
     * The same PSR-17 factory instance is used for HTTP message
     * creation and application factory construction.
     */
    public function __construct()
    {
        $this->httpFactory = new Psr17Factory();

        $this->applicationFactory = new ApplicationFactoryFixture(
            $this->httpFactory,
        );

        $this->consoleTools = new ConsoleTools();
        $this->filesystemTools = new FilesystemTools();
        $this->twigTools = new TwigTools();
    }

    /**
     * Returns the PSR-17 factory associated with this instance.
     *
     * Allows tests to create HTTP messages and related objects
     * directly when the provided convenience methods are insufficient.
     *
     * @return Psr17Factory The underlying HTTP message factory.
     */
    public function httpFactory(): Psr17Factory
    {
        return $this->httpFactory;
    }

    /**
     * Creates a PSR-7 server request.
     *
     * The request is constructed using the underlying PSR-17 factory
     * and is not dispatched to an application.
     *
     * @param string $method HTTP request method.
     * @param string $uri Request URI.
     *
     * @return ServerRequestInterface The constructed server request.
     */
    public function createRequest(
        string $method,
        string $uri,
    ): ServerRequestInterface {
        return $this->httpFactory->createServerRequest(
            $method,
            $uri,
        );
    }

    /**
     * Creates a PSR-7 response with the supplied status code.
     *
     * The response is created without additional headers or body content.
     *
     * @param int $statusCode HTTP response status code.
     *
     * @return ResponseInterface The constructed HTTP response.
     */
    public function createResponse(
        int $statusCode = 200,
    ): ResponseInterface {
        return $this->httpFactory->createResponse($statusCode);
    }

    /**
     * Creates an application factory with the supplied dependencies.
     *
     * Delegates construction to the application factory fixture
     * while preserving the supplied container and logger instances.
     *
     * No application is assembled or booted by this method.
     *
     * @param ContainerInterface $container Container used for
     *                                      module resolution.
     * @param LoggerInterface $logger Logger used by the application
     *                                infrastructure.
     *
     * @return ApplicationFactory The configured application factory.
     */
    public function createApplicationFactory(
        ContainerInterface $container,
        LoggerInterface $logger = new NullLogger(),
    ): ApplicationFactory {
        return $this->applicationFactory->create(
            $container,
            $logger,
        );
    }

    /**
     * Creates a module registry with all supplied definitions enabled.
     *
     * Normalizes the variadic definitions into a sequential list
     * and derives the enabled module identifiers from that list.
     *
     * Module registration and validation remain the responsibility
     * of the module registry.
     *
     * This method does not resolve, instantiate, or load modules.
     *
     * @param ModuleDefinition ...$definitions Module definitions
     *                                         to register and enable.
     *
     * @return ModuleRegistry The configured module registry.
     */
    public function createEnabledModuleRegistry(
        ModuleDefinition ...$definitions,
    ): ModuleRegistry {
        $definitions = array_values($definitions);

        return ModuleRegistry::fromDefinitions(
            definitions: $definitions,
            enabledModuleIds: array_map(
                static fn (ModuleDefinition $definition): string =>
                $definition->id,
                $definitions,
            ),
        );
    }

    /**
     * Creates a route returning a predefined HTTP response.
     *
     * The route handler constructs a new Symfony HttpFoundation
     * response for each invocation using the supplied body and
     * status code.
     *
     * The response does not depend on the incoming request.
     *
     * @param string $name Unique route name.
     * @param string $path Route path or path pattern.
     * @param string $body Response body content.
     * @param list<string> $methods Supported HTTP methods.
     * @param int $statusCode HTTP response status code.
     *
     * @return RouteDefinition The constructed route definition.
     */
    public function createStaticRoute(
        string $name,
        string $path,
        string $body,
        array $methods = ['GET'],
        int $statusCode = 200,
    ): RouteDefinition {
        return new RouteDefinition(
            name: $name,
            path: $path,
            methods: $methods,
            handler: static fn (Request $request): Response =>
            new Response($body, $statusCode),
        );
    }

    /**
     * Creates a route whose handler throws the supplied throwable.
     *
     * The original throwable instance is preserved and thrown
     * whenever the route handler is invoked.
     *
     * This allows tests to verify error handling, exception identity,
     * logging, and request correlation without constructing
     * dedicated route handlers.
     *
     * The throwable is not thrown during route construction.
     *
     * @param string $name Unique route name.
     * @param string $path Route path or path pattern.
     * @param Throwable $cause Throwable raised by the route handler.
     * @param list<string> $methods Supported HTTP methods.
     *
     * @return RouteDefinition The constructed failing route definition.
     */
    public function createFailingRoute(
        string $name,
        string $path,
        Throwable $cause,
        array $methods = ['GET'],
    ): RouteDefinition {
        return new RouteDefinition(
            name: $name,
            path: $path,
            methods: $methods,
            handler: static function (Request $request) use ($cause): Response {
                throw $cause;
            },
        );
    }

    /**
     * Creates a middleware definition for application assembly tests.
     *
     * Community origin is used by default. Built-in origin may be
     * supplied explicitly when required by a test scenario.
     *
     * Identifier and origin validation remain the responsibility
     * of the middleware definition.
     *
     * The supplied middleware instance is preserved without
     * executing or wrapping it.
     *
     * @param string $id Middleware identifier.
     * @param MiddlewareInterface $middleware Middleware instance.
     * @param MiddlewareOrigin $origin Declared middleware origin.
     *
     * @return MiddlewareDefinition The constructed middleware definition.
     *
     * @throws InvalidMiddlewareDefinitionException If the identifier
     *         or its associated origin is invalid.
     */
    public function createMiddlewareDefinition(
        string $id,
        MiddlewareInterface $middleware,
        MiddlewareOrigin $origin = MiddlewareOrigin::Community,
    ): MiddlewareDefinition {
        return new MiddlewareDefinition(
            id: $id,
            middleware: $middleware,
            origin: $origin,
        );
    }

    /**
     * Creates an assembled application with the supplied configuration.
     *
     * Constructs an application factory and delegates application
     * assembly to it using the supplied module registry, routes,
     * middleware definitions, and logger.
     *
     * An empty module registry is created when none is supplied.
     *
     * The application kernel is not booted during construction.
     * Kernel booting may be performed explicitly or triggered
     * through the application's HTTP pipeline.
     *
     * This method is intended for tests that require an assembled
     * application rather than direct access to its factory.
     *
     * @param ContainerInterface $container Container used for
     *                                      module resolution.
     * @param ModuleRegistry|null $registry Optional module registry.
     * @param list<RouteDefinition> $applicationRoutes Application-level
     *                                                  route definitions.
     * @param list<MiddlewareDefinition> $middlewares Community middleware
     *                                                definitions.
     * @param LoggerInterface $logger Logger used by the application
     *                                infrastructure.
     *
     * @return Application The assembled application.
     *
     * @throws ContainerExceptionInterface If module resolution fails
     *         with a container exception.
     * @throws InvalidMiddlewareDefinitionException If the supplied
     *         middleware definitions are invalid.
     */
    public function createApplication(
        ContainerInterface $container,
        ?ModuleRegistry $registry = null,
        array $applicationRoutes = [],
        array $middlewares = [],
        LoggerInterface $logger = new NullLogger(),
    ): Application {
        return $this->createApplicationFactory(
            $container,
            $logger,
        )->create(
            registry: $registry ?? new ModuleRegistry(),
            applicationRoutes: $applicationRoutes,
            middlewares: $middlewares,
        );
    }

    /**
     * Returns the console tools associated with this instance.
     *
     * @return ConsoleTools The associated console testing tools.
     */
    public function console(): ConsoleTools
    {
        return $this->consoleTools;
    }

    /**
     * Returns the filesystem tools associated with this instance.
     *
     * @return FilesystemTools The associated filesystem testing tools.
     */
    public function filesystem(): FilesystemTools
    {
        return $this->filesystemTools;
    }

    /**
     * Returns the Twig tools associated with this instance.
     *
     * @return TwigTools The associated Twig testing tools.
     */
    public function twig(): TwigTools
    {
        return $this->twigTools;
    }

    /**
     * Creates an independent container using the default Core services
     * and optional application-specific definitions.
     *
     * @param array<string, mixed> $definitions Application service definitions.
     *
     * @throws Exception
     */
    public function createContainer(array $definitions = []): ContainerInterface
    {
        return new ContainerFactory()->create($definitions);
    }

    /**
     * Resolves a service and verifies that it matches the requested type.
     *
     * @template T of object
     *
     * @param class-string<T> $serviceClass
     *
     * @return T
     */
    public function resolve(
        ContainerInterface $container,
        string $serviceClass,
    ): object {
        $service = $container->get($serviceClass);

        Assert::assertInstanceOf($serviceClass, $service);

        return $service;
    }
}
