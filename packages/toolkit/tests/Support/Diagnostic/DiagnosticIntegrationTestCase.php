<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support\Diagnostic;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provides isolated application runtimes and route helpers for diagnostic tests.
 */
abstract class DiagnosticIntegrationTestCase extends TestCase
{
    /**
     * Creates and boots an isolated application runtime
     * with the supplied application routes.
     *
     * @param list<RouteDefinition> $routes
     */
    protected function bootRuntime(array $routes = []): ApplicationRuntime
    {
        $container = new ContainerFactory()->create();

        $factory = $container->get(ApplicationFactory::class);

        $this->assertInstanceOf(ApplicationFactory::class, $factory);

        $runtime = $factory->createRuntime(
            registry: new ModuleRegistry(),
            applicationRoutes: $routes,
        );

        $runtime->application->boot();

        return $runtime;
    }

    /**
     * Creates a route with a no-op handler for registration checks.
     *
     * @param list<string> $methods
     */
    protected function createRoute(string $name, string $path, array $methods): RouteDefinition
    {
        return new RouteDefinition(
            $name,
            $path,
            $methods,
            static fn (Request $request): Response => new Response(),
        );
    }

    /**
     * Runs the Core route diagnostic against the application's own router.
     */
    protected function runRouteDiagnostic(ApplicationRuntime $runtime): DiagnosticReport
    {
        $runner = new DiagnosticRunner();

        return $runner->run([new RouteConflictDiagnostic($runtime->router)]);
    }
}
