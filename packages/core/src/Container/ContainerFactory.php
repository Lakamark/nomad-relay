<?php

declare(strict_types=1);

namespace NomadRelay\Container;

use DI\ContainerBuilder;
use Exception;
use Psr\Container\ContainerInterface;

/**
 * Builds dependency injection containers for NomadRelay applications.
 *
 * Uses PHP-DI as the default implementation and exposes the PSR-11
 * container contract to consuming applications.
 *
 * The factory is stateless and can be reused across independent
 * application instances without requiring environment configuration
 * or a predefined project directory structure.
 */
final readonly class ContainerFactory
{
    /**
     * Creates a container with the default Core service definitions.
     *
     * Application definitions are registered after the Core definitions
     * and take precedence when the same service identifier is used.
     *
     * Each invocation creates a new container. Explicitly supplied
     * object instances retain their identity across registrations.
     *
     * Container creation does not boot the kernel, load modules,
     * or initialize the HTTP pipeline.
     *
     * @param array<string, mixed> $definitions Application service definitions
     *     using the definition formats supported by PHP-DI.
     *
     * @return ContainerInterface A newly created PSR-11 container.
     * @throws Exception
     */
    public function create(array $definitions = []): ContainerInterface
    {
        $builder = new ContainerBuilder();

        $builder->addDefinitions(
            new CoreServiceDefinitions()->definitions(),
        );

        $builder->addDefinitions($definitions);

        return $builder->build();
    }
}
