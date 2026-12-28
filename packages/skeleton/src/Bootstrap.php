<?php

declare(strict_types=1);

namespace App;

use App\Providers\ApplicationServiceProvider;
use InvalidArgumentException;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\EnvironmentKeysLoader;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use SensitiveParameter;
use Symfony\Component\Console\Application;
use UnexpectedValueException;

/** Wire the application's HTTP and console entry points to the same Core runtime. */
final readonly class Bootstrap
{
    public ApplicationRuntime $runtime;
    private ModuleRegistry $modules;

    /**
     * Initialize the application runtime shared by HTTP and console.
     *
     * Environment settings and application service definitions are
     * resolved before constructing the dependency injection container.
     *
     * @param array<string, array{
     *     class: class-string,
     *     origin: ModuleOrigin,
     *     enabled: bool
     * }>|null $modules Optional module configuration override.
     * @param string|null $projectDirectory Application root directory.
     * @param array<string, string>|null $systemEnvironment Explicit system
     *     environment values or null to discover process variables.
     * @param (callable(array<string, string>, ModuleRegistry): array<string, mixed>)|null $serviceProvider
     *     Optional application service provider override.
     */
    public function __construct(
        ?array $modules = null,
        ?string $projectDirectory = null,
        #[SensitiveParameter]
        ?array $systemEnvironment = null,
        ?callable $serviceProvider = null,
    ) {
        $projectDirectory ??= dirname(__DIR__);

        $modules ??= require $projectDirectory . '/config/modules.php';

        $this->modules = $this->createModuleRegistry($modules);

        $environment = $this->resolveEnvironment(
            $projectDirectory,
            $systemEnvironment
        );

        $config = ApplicationConfig::fromEnvironment($environment);

        $services = $this->loadProvider(
            $environment,
            $serviceProvider
        );

        $container = new ContainerFactory()->create(
            [ApplicationConfig::class => $config] + $services
        );

        $factory = $container->get(ApplicationFactory::class);

        if (!$factory instanceof ApplicationFactory) {
            throw new UnexpectedValueException(
                'The container must provide an ApplicationFactory instance.'
            );
        }

        $this->runtime = $factory->createRuntime($this->modules);
    }

    /** Build the CLI only when needed and diagnose the application's actual routes. */
    public function console(): Application
    {
        $router = $this->runtime->router;

        return new ConsoleFactory()->create('NomadRelay Skeleton', 'dev', [
            new ModuleListCommand($this->modules),
            new RouteListCommand($router),
            new DiagnosticRunCommand(new DiagnosticRunner(), [new RouteConflictDiagnostic($router)]),
        ]);
    }

    /**
     * Validate the module configuration and create the module registry.
     *
     * Module identifiers and classes are validated by Core.
     *
     * @throws InvalidArgumentException If the configuration is malformed.
     */
    private function createModuleRegistry(mixed $modules): ModuleRegistry
    {
        if (!is_array($modules)) {
            throw new InvalidArgumentException(
                'Module configuration must be an array.'
            );
        }

        $definitions = [];
        $enabledModuleIds = [];

        foreach ($modules as $id => $module) {
            if (!is_string($id)) {
                throw new InvalidArgumentException(
                    'Module identifiers must be strings.'
                );
            }

            if (!is_array($module)) {
                throw new InvalidArgumentException(
                    "Module $id configuration must be an array."
                );
            }

            if (!is_string($module['class'] ?? null)) {
                throw new InvalidArgumentException(
                    "Module $id requires a class name."
                );
            }

            if (!(($module['origin'] ?? null) instanceof ModuleOrigin)) {
                throw new InvalidArgumentException(
                    "Module $id requires a valid origin."
                );
            }

            if (!is_bool($module['enabled'] ?? null)) {
                throw new InvalidArgumentException(
                    "Module $id requires a boolean enabled flag."
                );
            }

            $definitions[] = new ModuleDefinition(
                $id,
                $module['class'],
                $module['origin']
            );

            if ($module['enabled']) {
                $enabledModuleIds[] = $id;
            }
        }

        return ModuleRegistry::fromDefinitions(
            $definitions,
            $enabledModuleIds
        );
    }

    /**
     * Resolve registered environment values from optional
     * environment files and system variables.
     *
     * @param string $projectDirectory Application root directory.
     * @param array<string, string>|null $systemEnvironment Explicit system
     *     environment values or null to discover process variables.
     *
     * @return array<string, string> Resolved environment values.
     */
    private function resolveEnvironment(
        string $projectDirectory,
        #[SensitiveParameter]
        ?array $systemEnvironment,
    ): array {
        $keys = new EnvironmentKeysLoader()->load(
            $projectDirectory . '/config/environment.php'
        );

        return new EnvironmentLoader($keys)->load(
            $projectDirectory,
            $systemEnvironment
        );
    }

    /**
     * Loads application-specific service definitions using
     * the resolved environment and registered modules.
     *
     * @param array<string, string> $environment Resolved environment values.
     * @param (callable(array<string, string>, ModuleRegistry): array<string, mixed>)|null $serviceProvider
     *     Optional application service provider override.
     *
     * @return array<string, mixed> Application service definitions.
     */
    private function loadProvider(
        #[SensitiveParameter]
        array $environment,
        ?callable $serviceProvider,
    ): array {
        if ($serviceProvider !== null) {
            return $serviceProvider($environment, $this->modules);
        }

        return new ApplicationServiceProvider()->register(
            $environment,
            new ModuleRegistryView($this->modules),
        );
    }
}
