<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support;

use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Http\Middleware\MiddlewareDefinition;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use Psr\Container\ContainerInterface;

/**
 * Provides explicit application booting for integration tests.
 *
 * Each call returns a separate runtime. The properties refer to the
 * most recently booted application and are available after boot succeeds.
 */
abstract class ApplicationTestCase extends TestBase
{
    use HttpAssertionTrait;

    protected ApplicationRuntime $runtime;

    protected Application $application;

    /**
     * Builds and boots a runtime through the container's application factory.
     *
     * @param list<RouteDefinition> $applicationRoutes Application routes.
     * @param list<MiddlewareDefinition> $middlewares Community middleware.
     */
    protected function bootApplication(
        ?ModuleRegistry $registry = null,
        array $applicationRoutes = [],
        array $middlewares = [],
        ?ContainerInterface $container = null,
    ): ApplicationRuntime {
        $factory = $this->tools->resolve(
            $container ?? $this->tools->createContainer(),
            ApplicationFactory::class,
        );

        $runtime = $factory->createRuntime(
            registry: $registry ?? new ModuleRegistry(),
            applicationRoutes: $applicationRoutes,
            middlewares: $middlewares,
        );

        $runtime->application->boot();

        $this->runtime = $runtime;
        $this->application = $runtime->application;

        return $runtime;
    }
}
