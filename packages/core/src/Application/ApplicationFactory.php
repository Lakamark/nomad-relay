<?php

declare(strict_types=1);

namespace NomadRelay\Application;

use NomadRelay\Exception\Http\InvalidMiddlewareDefinitionException;
use NomadRelay\Http\HttpPipeline;
use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\KernelBootMiddleware;
use NomadRelay\Http\Middleware\MiddlewareDefinition;
use NomadRelay\Http\Middleware\MiddlewareOrigin;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Http\RouterRequestHandler;
use NomadRelay\Kernel;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Routing\Controller\ControllerRouteCollection;
use NomadRelay\Routing\Controller\ControllerRouteProvider;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

/**
 * Creates assembled NomadRelay applications.
 *
 * Coordinates the construction of the application kernel,
 * router, and HTTP infrastructure.
 */
final readonly class ApplicationFactory
{
    /**
     * Initializes the application factory with its required dependencies.
     *
     * @param ModuleLoaderFactory $moduleLoaderFactory Factory responsible
     *        for resolving enabled modules.
     * @param ResponseFactoryInterface $responseFactory PSR-17 response factory.
     * @param StreamFactoryInterface $streamFactory PSR-17 stream factory.
     * @param UploadedFileFactoryInterface $uploadedFileFactory PSR-17
     *        uploaded file factory.
     * @param ServerRequestFactoryInterface $serverRequestFactory PSR-17
     *        server request factory.
     * @param LoggerInterface $logger Logger used for HTTP error reporting.
     * @param ControllerRouteProvider|null $controllerRoutes Optional controller route provider.
     */
    public function __construct(
        private ModuleLoaderFactory $moduleLoaderFactory,
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory,
        private UploadedFileFactoryInterface $uploadedFileFactory,
        private ServerRequestFactoryInterface $serverRequestFactory,
        private LoggerInterface $logger = new NullLogger(),
        private ?ControllerRouteProvider $controllerRoutes = null,
    ) {
    }

    /**
     * Creates an HTTP application using the provided module registry,
     * application routes and middleware definitions.
     *
     * @param ModuleRegistry $registry Registered application modules.
     * @param list<RouteDefinition> $applicationRoutes Application routes.
     * @param array<array-key, mixed> $middlewares Community middleware
     *         definitions, provided as a sequentially indexed list
     *         of MiddlewareDefinition instances.
     */
    public function create(
        ModuleRegistry $registry,
        array $applicationRoutes = [],
        array $middlewares = [],
    ): Application {
        return $this->createRuntime(
            registry: $registry,
            applicationRoutes: $applicationRoutes,
            middlewares: $middlewares,
        )->application;
    }

    /**
     * Creates an application from the registered modules.
     *
     * Validates community middleware definitions before resolving
     * enabled modules.
     *
     * Shares the resolved module instances between the kernel and
     * the router, and assembles the HTTP pipeline with the required
     * built-in middleware execution order.
     *
     * The application is assembled without booting its kernel.
     *
     *  The runtime exposes a read-only view of the supplied module
     *  registry. Changes to the registry remain visible through the
     *  view without rebuilding the application or its routes.
     *
     * @param ModuleRegistry $registry Application module registry.
     * @param list<RouteDefinition> $applicationRoutes Routes declared
     *        by the application.
     * @param array<array-key, mixed> $middlewares Community middleware
     *        definitions, provided as a sequentially indexed list
     *        of MiddlewareDefinition instances.
     *
     * @return ApplicationRuntime Assembled application.
     *
     * @throws ContainerExceptionInterface If module resolution fails
     *         through the container.
     * @throws InvalidMiddlewareDefinitionException If the middleware
     *         collection contains invalid definitions, invalid origins,
     *         duplicate identifiers, or is not a list.
     */
    public function createRuntime(
        ModuleRegistry $registry,
        array $applicationRoutes = [],
        array $middlewares = [],
    ): ApplicationRuntime {
        $this->validateCommunityMiddlewares($middlewares);

        $loader = $this->moduleLoaderFactory->create($registry);

        $kernel = new Kernel($loader);

        $modules = $loader->modules();

        $router = new Router(
            $modules,
            $applicationRoutes,
            $this->controllerRoutes === null
                ? null
                : new ControllerRouteCollection(
                    $modules,
                    $this->controllerRoutes,
                ),
        );

        $handler = new RouterRequestHandler(
            $router,
            new HttpFoundationFactory(),
            new PsrHttpFactory(
                $this->serverRequestFactory,
                $this->streamFactory,
                $this->uploadedFileFactory,
                $this->responseFactory,
            ),
        );

        $definitions = [
            ...$this->createBuiltInMiddlewares($kernel),
            ...$middlewares,
        ];

        $pipeline = new HttpPipeline(
            $handler,
            array_map(
                static fn (MiddlewareDefinition $definition): MiddlewareInterface =>
                $definition->middleware,
                $definitions,
            ),
        );

        return new ApplicationRuntime(
            application: new Application($kernel, $pipeline),
            router: $router,
            modules: new ModuleRegistryView($registry),
        );
    }

    /**
     * Creates the built-in middleware definitions.
     *
     * Preserves the execution order required for request
     * correlation, error handling, and automatic kernel booting.
     *
     * @param Kernel $kernel Shared application kernel.
     *
     * @return list<MiddlewareDefinition>
     */
    private function createBuiltInMiddlewares(Kernel $kernel): array
    {
        return [
            new MiddlewareDefinition(
                id: 'nomadrelay.error-outer',
                middleware: new ErrorMiddleware(
                    $this->responseFactory,
                    $this->logger,
                ),
                origin: MiddlewareOrigin::BuiltIn,
            ),
            new MiddlewareDefinition(
                id: 'nomadrelay.request-id',
                middleware: new RequestIdMiddleware(),
                origin: MiddlewareOrigin::BuiltIn,
            ),
            new MiddlewareDefinition(
                id: 'nomadrelay.error-inner',
                middleware: new ErrorMiddleware(
                    $this->responseFactory,
                    $this->logger,
                ),
                origin: MiddlewareOrigin::BuiltIn,
            ),
            new MiddlewareDefinition(
                id: 'nomadrelay.kernel-boot',
                middleware: new KernelBootMiddleware($kernel),
                origin: MiddlewareOrigin::BuiltIn,
            ),
        ];
    }

    /**
     * Validates externally provided middleware definitions.
     *
     * Middleware definitions must be provided as a sequentially
     * indexed list of MiddlewareDefinition instances.
     *
     * Only community middleware definitions may be supplied
     * by the application consumer.
     *
     * Middleware identifiers must be unique within the supplied
     * collection.
     *
     * Built-in middleware composition remains the exclusive
     * responsibility of the application factory.
     *
     * @param array<array-key, mixed> $middlewares Middleware definitions.
     *
     * @phpstan-assert list<MiddlewareDefinition> $middlewares
     *
     * @throws InvalidMiddlewareDefinitionException If the collection
     *         is not a list or contains an invalid definition,
     *         an invalid origin, or a duplicate identifier.
     */
    private function validateCommunityMiddlewares(array $middlewares): void
    {
        if (!array_is_list($middlewares)) {
            throw new InvalidMiddlewareDefinitionException(
                'Middleware definitions must be provided as a list.',
            );
        }

        $identifiers = [];

        foreach ($middlewares as $index => $definition) {
            if (!$definition instanceof MiddlewareDefinition) {
                throw new InvalidMiddlewareDefinitionException(sprintf(
                    'Middleware definition at index %d must be an instance of MiddlewareDefinition.',
                    $index,
                ));
            }

            if ($definition->origin !== MiddlewareOrigin::Community) {
                throw new InvalidMiddlewareDefinitionException(sprintf(
                    'Middleware "%s" must have a Community origin.',
                    $definition->id,
                ));
            }

            if (isset($identifiers[$definition->id])) {
                throw new InvalidMiddlewareDefinitionException(sprintf(
                    'Middleware identifier "%s" is already registered.',
                    $definition->id,
                ));
            }

            $identifiers[$definition->id] = true;
        }
    }
}
