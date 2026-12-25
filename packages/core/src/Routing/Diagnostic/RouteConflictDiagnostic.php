<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Routing\Router;

/**
 * Inspects registered routes for conflicts and exposes
 * standardized diagnostic results.
 *
 * Conflict detection is delegated to the application router.
 */
final readonly class RouteConflictDiagnostic implements DiagnosticInterface
{
    /**
     * Receives the router responsible for route inspection.
     */
    public function __construct(
        private Router $router,
    ) {
    }

    /**
     * Inspects registered routes for conflicts.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        $conflicts = $this->router->diagnoseRoutes();

        if ($conflicts === []) {
            yield DiagnosticResult::success(
                code: 'route.conflicts.none',
                message: 'No route conflicts detected.',
            );

            return;
        }

        foreach ($conflicts as $conflict) {
            yield $this->createConflictResult($conflict);
        }
    }

    /**
     * Converts a route conflict into a standardized error diagnostic
     * without exposing internal route information.
     */
    private function createConflictResult(
        RouteConflict $conflict,
    ): DiagnosticResult {
        $message = match ($conflict->type) {
            RouteConflictType::DuplicateName =>
            'Duplicate route name detected.',

            RouteConflictType::MethodOverlap =>
            'Overlapping route methods detected.',
        };

        return DiagnosticResult::error(
            code: $conflict->type->value,
            message: $message,
        );
    }
}
