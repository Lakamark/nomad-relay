<?php

declare(strict_types=1);

namespace NomadRelay\Routing;

use Closure;
use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RouteRegistrationsProviderInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\Adapter\Symfony\RouteCollectionAdapter;
use NomadRelay\Routing\Diagnostic\RouteConflict;
use NomadRelay\Routing\Diagnostic\RouteConflictDetector;
use NomadRelay\Routing\Validator\RouteDefinitionValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\InvalidParameterException;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;

/**
 * Coordinates route collection, request matching
 * and URI generation.
 */
final readonly class Router
{
    /**
     * @param list<ModuleInterface> $modules Active modules in boot order.
     * @param list<RouteDefinition> $applicationRoutes Application routes.
     * @param RoutesProviderInterface|null $controllerRoutes Additional controller routes.
     */
    public function __construct(
        private array $modules,
        private array $applicationRoutes = [],
        private ?RoutesProviderInterface $controllerRoutes = null,
    ) {
    }

    /**
     * Returns validated application and active module route definitions.
     *
     * Ensures that route names are unique and that equivalent
     * route paths do not accept overlapping HTTP methods.
     *
     * @return list<RouteDefinition>
     *
     * @throws DuplicateRouteNameException If multiple routes share a name.
     * @throws ConflictingRouteException If equivalent route paths
     *         accept overlapping HTTP methods.
     */
    public function routes(): array
    {
        $definitions = iterator_to_array(
            $this->routeDefinitions(),
            false,
        );

        RouteDefinitionValidator::validateUniqueNames($definitions);
        RouteDefinitionValidator::validateMethodConflicts($definitions);

        return $definitions;
    }

    /**
     * Inspects application, module and discovered controller routes
     * for registration conflicts.
     *
     * Collects all detected conflicts without triggering the
     * standard route validation exceptions.
     *
     * Route collection and controller discovery exceptions
     * are propagated to the caller.
     *
     * @return list<RouteConflict> Detected route conflicts
     *         in registration order.
     */
    public function diagnoseRoutes(): array
    {
        return new RouteConflictDetector()->detect(
            $this->routeDefinitions(withOrigins: true),
        );
    }

    /**
     * Handles an HTTP request by executing the matching route handler.
     *
     * Route parameters and the matched route name are added to the
     * original request attributes before the handler is executed.
     *
     * Existing attributes are preserved unless their names conflict
     * with matched route attributes.
     *
     * Returns a JSON response with status 404 when no route matches,
     * or status 405 with an Allow header when the method is not allowed.
     *
     * Exceptions thrown by route handlers are propagated to the caller.
     *
     * @throws DuplicateRouteNameException If multiple routes share a name.
     * @throws ConflictingRouteException If route definitions conflict.
     */
    public function handle(Request $request): Response
    {
        $collection = $this->createRouteCollection();

        $context = new RequestContext();
        $matcher = new UrlMatcher($collection, $context);

        try {
            $match = $matcher->matchRequest($request);
        } catch (ResourceNotFoundException) {
            return new JsonResponse(
                ['error' => 'Not found'],
                Response::HTTP_NOT_FOUND,
            );
        } catch (MethodNotAllowedException $exception) {
            $allowedMethods = $exception->getAllowedMethods();

            if (
                in_array('GET', $allowedMethods, true)
                && !in_array('HEAD', $allowedMethods, true)
            ) {
                $allowedMethods[] = 'HEAD';
            }

            return new JsonResponse(
                ['error' => 'Method not allowed'],
                Response::HTTP_METHOD_NOT_ALLOWED,
                [
                    'Allow' => implode(', ', $allowedMethods),
                ],
            );
        }

        /** @var Closure(Request): Response $handler */
        $handler = $match['_controller'];

        unset($match['_controller']);

        $request->attributes->add($match);

        return $handler($request);
    }

    /**
     * Generates an absolute path for a named route.
     *
     * Route parameters are substituted into the path. Additional
     * parameters are appended as a query string.
     *
     * URI generation does not require an active HTTP request.
     *
     * @param string $name The registered route name.
     * @param array<string, mixed> $parameters Route and query parameters.
     *
     * @return string The generated URI without scheme or host.
     *
     * @throws DuplicateRouteNameException If multiple routes share a name.
     * @throws ConflictingRouteException If route definitions conflict.
     * @throws RouteNotFoundException If the route name is unknown.
     * @throws MissingMandatoryParametersException If required parameters are missing.
     * @throws InvalidParameterException If a parameter violates route requirements.
     */
    public function generateUri(string $name, array $parameters = []): string
    {
        $collection = $this->createRouteCollection();

        $context = new RequestContext();
        $generator = new UrlGenerator($collection, $context);

        return $generator->generate(
            $name,
            $parameters,
        );
    }

    /**
     * Collects application, module and discovered controller routes
     * in registration order.
     *
     * Registration metadata is collected only when explicitly
     * requested for diagnostic inspection.
     *
     * @param bool $withOrigins Include available registration origins.
     *
     * @return ($withOrigins is true
     *     ? iterable<RouteDefinition|RouteRegistration>
     *     : iterable<RouteDefinition>)
     */
    private function routeDefinitions(bool $withOrigins = false): iterable
    {
        foreach ($this->applicationRoutes as $route) {
            yield $withOrigins
                ? new RouteRegistration(
                    definition: $route,
                    origin: RouteOrigin::application(),
                )
                : $route;
        }

        foreach ($this->modules as $module) {
            if (!$module instanceof RoutesProviderInterface) {
                continue;
            }

            if (
                $withOrigins
                && $module instanceof RouteRegistrationsProviderInterface
            ) {
                yield from $module->registrations();

                continue;
            }

            foreach ($module->routes() as $route) {
                yield $withOrigins
                    ? new RouteRegistration(
                        definition: $route,
                        origin: RouteOrigin::module($module::class),
                    )
                    : $route;
            }
        }

        if ($this->controllerRoutes === null) {
            return;
        }

        if (
            $withOrigins
            && $this->controllerRoutes instanceof RouteRegistrationsProviderInterface
        ) {
            yield from $this->controllerRoutes->registrations();

            return;
        }

        yield from $this->controllerRoutes->routes();
    }

    /**
     * Builds a Symfony route collection from validated route definitions.
     *
     * @throws DuplicateRouteNameException If multiple routes share a name.
     * @throws ConflictingRouteException If route definitions conflict.
     */
    private function createRouteCollection(): RouteCollection
    {
        return new RouteCollectionAdapter()->create($this->routes());
    }
}
