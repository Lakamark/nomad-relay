<?php

declare(strict_types=1);

namespace NomadRelay\Bridge;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Container\ContainerFactory;
use SensitiveParameter;
use UnexpectedValueException;

/**
 * Coordinates application runtime construction using NomadRelay
 * Core components.
 *
 * The bridge provides an optional application initialization
 * workflow without requiring a specific application structure.
 */
final readonly class ApplicationBootstrapper
{
    /**
     * Creates an application runtime using Core service definitions
     * and an initially empty module registry.
     *
     * @param string $projectDirectory Application root directory.
     * @param array<string, string>|null $systemEnvironment Explicit system
     *     environment values or null to discover process variables.
     *
     * @throws UnexpectedValueException If the container does not
     *     provide a valid application factory.
     */
    public function createRuntime(
        string $projectDirectory,
        #[SensitiveParameter]
        ?array $systemEnvironment = null,
    ): ApplicationRuntime {
        $modules = new ModuleRegistryFactory()->create([]);

        $container = new ContainerFactory()->create();

        $factory = $container->get(ApplicationFactory::class);

        if (!$factory instanceof ApplicationFactory) {
            throw new UnexpectedValueException(
                'The container must provide an ApplicationFactory instance.'
            );
        }

        return $factory->createRuntime($modules);
    }
}
