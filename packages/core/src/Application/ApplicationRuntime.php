<?php

declare(strict_types=1);

namespace NomadRelay\Application;

use NomadRelay\Routing\Router;

/**
 * Provides access to the shared components of an application.
 *
 * Allows development tools and application infrastructure
 * to reuse existing runtime instances without reconstructing
 * application components.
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
     */
    public function __construct(
        public Application $application,
        public Router $router,
    ) {
    }
}
