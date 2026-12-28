<?php

declare(strict_types=1);

namespace NomadRelay\Bridge;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Exception\Bridge\InvalidApplicationFactoryException;
use NomadRelay\Exception\Bridge\ReservedServiceOverrideException;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\ModuleRegistryView;
use SensitiveParameter;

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
     * Creates an application runtime using resolved environment
     * settings and Core service definitions.
     *
     * Environment values are resolved and validated before
     * constructing the dependency injection container.
     *
     * @param string $projectDirectory Application root directory.
     * @param array<string, string>|null $systemEnvironment Explicit system
     *     environment values or null to discover process variables.
     * @param EnvironmentKeys $environmentKeys Application-specific
     *      required and optional environment key declarations.
     * @param array<array-key, mixed> $modules Application module configuration.
     * @param ApplicationProviderInterface|null $provider Optional application
     *      provider supplying additional service definitions. The provider
     *      is redacted from exception trace arguments because it may
     *      contain sensitive configuration values.
     *
     * @throws InvalidConfigurationException If application settings are invalid.
     * @throws InvalidApplicationFactoryException If the container
     *      returns an incompatible application factory.
     * @throws InvalidModuleDefinitionException If a module configuration
     *      or definition is invalid.
     * @throws ReservedServiceOverrideException If the application
     *      provider attempts to override a reserved service.
     */
    public function createRuntime(
        string $projectDirectory,
        #[SensitiveParameter]
        ?array $systemEnvironment = null,
        EnvironmentKeys $environmentKeys = new EnvironmentKeys(),
        array $modules = [],
        #[SensitiveParameter]
        ?ApplicationProviderInterface $provider = null,
    ): ApplicationRuntime {
        $environment = new EnvironmentLoader($environmentKeys)->load(
            $projectDirectory,
            $systemEnvironment,
        );

        $config = ApplicationConfig::fromEnvironment($environment);

        $registry = new ModuleRegistryFactory()->create($modules);

        $services = $provider?->register(
            $environment,
            new ModuleRegistryView($registry),
        ) ?? [];

        if (array_key_exists(ApplicationConfig::class, $services)) {
            throw ReservedServiceOverrideException::forService(
                ApplicationConfig::class
            );
        }

        $container = new ContainerFactory()->create(
            [ApplicationConfig::class => $config] + $services
        );

        $factory = $container->get(ApplicationFactory::class);

        if (!$factory instanceof ApplicationFactory) {
            throw InvalidApplicationFactoryException::incompatibleInstance();
        }

        return $factory->createRuntime($registry);
    }
}
