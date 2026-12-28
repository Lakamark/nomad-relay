<?php

declare(strict_types=1);

namespace NomadRelay\Bridge;

use Exception;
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
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Exception\Module\InvalidModuleException;
use NomadRelay\Modules\ModuleRegistryView;
use Psr\Container\ContainerExceptionInterface;
use ReflectionException;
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
     * Creates an independent application runtime using Core components
     * and optional application-specific service definitions.
     *
     * Environment values are resolved and validated before module
     * registration and dependency injection container construction.
     *
     * The application provider receives the resolved environment
     * and a read-only view of the module registry.
     *
     * Each invocation creates a new module registry and container.
     * Objects explicitly supplied by providers may retain their identity.
     *
     * @param string $projectDirectory Application root directory.
     * @param array<string, string>|null $systemEnvironment Explicit system
     *     environment values or null to discover process variables.
     *     An empty array disables process environment discovery.
     * @param EnvironmentKeys $environmentKeys Application-specific
     *     required and optional environment key declarations.
     * @param array<array-key, mixed> $modules Application module configuration.
     * @param ApplicationProviderInterface|null $provider Optional application
     *     provider supplying additional service definitions. The provider
     *     is redacted from exception trace arguments because it may
     *     contain sensitive configuration values.
     *
     * @return ApplicationRuntime The newly constructed application runtime.
     *
     * @throws InvalidEnvironmentFileException If an environment file
     *     cannot be read, exceeds the size limit or contains invalid syntax.
     * @throws InvalidEnvironmentKeyException If an environment file
     *     contains an invalid environment key.
     * @throws InvalidConfigurationException If application settings
     *     or required environment values are invalid.
     * @throws InvalidModuleDefinitionException If a module configuration
     *     or definition is invalid.
     * @throws ReflectionException If a module class cannot be reflected.
     * @throws ReservedServiceOverrideException If the application
     *     provider attempts to override a reserved service.
     * @throws ContainerExceptionInterface If a required service
     *     or application module cannot be resolved.
     * @throws InvalidApplicationFactoryException If the container
     *     returns an incompatible application factory.
     * @throws InvalidModuleException If a resolved module does not
     *     implement the required module contract.
     * @throws Exception If dependency injection container construction fails.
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
