<?php

declare(strict_types=1);

namespace NomadRelay\Application;

use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Routing\Router;

/**
 * Provides immutable references to the components of an application.
 *
 * Allows development tools and application infrastructure
 * to reuse existing runtime components without reconstructing them.
 *
 * The runtime does not manage the application lifecycle
 * or perform dependency resolution.
 */
final readonly class ApplicationRuntime
{
    /**
     * Creates an immutable collection of runtime references.
     *
     * @param Application $application HTTP application entry point.
     * @param Router $router Router used by the application.
     * @param ModuleRegistryView|null $modules Read-only view of the
     *     application module registry, when available.
     */
    public function __construct(
        public Application $application,
        public Router $router,
        public ?ModuleRegistryView $modules = null,
    ) {
    }
}
