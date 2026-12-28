<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Configuration;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\Environment;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Configuration\DashboardModule;
use NomadRelay\Tests\Fixtures\Configuration\DashboardService;
use NomadRelay\Tests\Unit\Configuration\Environment\EnvironmentLoaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;

/**
 * Boot a real Core application and observe the settings used by a Community module.
 */
final class EnvironmentCommunityModuleIntegrationTest extends EnvironmentLoaderTestCase
{
    /**
     * Verify the name captured during module loading and the shared typed settings.
     *
     * @param array<string, string> $system
     * @param array{string, Environment, bool, string, string} $expected
     */
    #[DataProvider('applicationSettings')]
    public function testCommunityModuleUsesResolvedSettingsDuringBoot(
        ?string $defaults,
        string $local,
        array $system,
        array $expected,
    ): void {
        if ($defaults !== null) {
            $this->writeEnvironmentFile('.env', $defaults);
        }

        $this->writeEnvironmentFile('.env.local', $local);
        $config = $this->loadConfiguration($system);
        $container = new ContainerFactory()->create([ApplicationConfig::class => $config]);

        // Let the application resolve the module before the test requests it.
        $this->bootApplication($container, true);

        $module = $container->get(DashboardModule::class);
        $this->assertInstanceOf(DashboardModule::class, $module);
        $this->assertSame($container->get(DashboardService::class), $module->dashboard);
        $this->assertSame($config, $module->dashboard->config);

        [$name, $environment, $debug, $timezone, $locale] = $expected;
        $this->assertSame($name, $module->loadedApplicationName());
        $this->assertSame($environment, $module->dashboard->config->environment);
        $this->assertSame($debug, $module->dashboard->config->debug);
        $this->assertSame($timezone, $module->dashboard->config->timezone->getName());
        $this->assertSame($locale, $module->dashboard->config->locale);
    }

    /**
     * Resolving an instance does not load it. Boot only loads enabled modules
     * and uses the configuration already registered before the file changed.
     */
    #[DataProvider('moduleStates')]
    public function testOnlyEnabledModulesCaptureTheRegisteredName(bool $enabled, ?string $expected): void
    {
        $this->writeEnvironmentFile('.env.local', 'APP_NAME=Before');
        $config = $this->loadConfiguration([]);
        $container = new ContainerFactory()->create([ApplicationConfig::class => $config]);
        $module = $container->get(DashboardModule::class);

        $this->assertInstanceOf(DashboardModule::class, $module);
        $this->assertNull($module->loadedApplicationName());

        $this->writeEnvironmentFile('.env.local', 'APP_NAME=After');
        $this->assertSame('After', $this->loadConfiguration([])->name);
        $this->bootApplication($container, $enabled);

        $this->assertSame($module, $container->get(DashboardModule::class));
        $this->assertSame($config, $module->dashboard->config);
        $this->assertSame($expected, $module->loadedApplicationName());
    }

    /**
     * Combine local preferences with built-in defaults, file values and explicit overrides.
     *
     * @return iterable<string, array{?string, string, array<string, string>,
     *     array{string, Environment, bool, string, string}}>
     */
    public static function applicationSettings(): iterable
    {
        yield 'personal file alone' => [
            null,
            "APP_NAME=NomadeHome\nAPP_LOCALE=fr-ca",
            [],
            ['NomadeHome', Environment::Production, false, 'America/Toronto', 'fr_CA'],
        ];
        yield 'empty local file' => [
            null,
            '',
            [],
            ['NomadRelay', Environment::Production, false, 'America/Toronto', 'en'],
        ];
        yield 'local settings inherit file timezone' => [
            "APP_NAME=Base\nAPP_TIMEZONE=Europe/Paris",
            "APP_NAME=Maison\nAPP_ENV=local\nAPP_DEBUG=on",
            [],
            ['Maison', Environment::Local, true, 'Europe/Paris', 'en'],
        ];
        yield 'local settings disable debug' => [
            "APP_ENV=development\nAPP_DEBUG=true\nAPP_NAME=Base",
            "APP_ENV=production\nAPP_DEBUG=0",
            [],
            ['Base', Environment::Production, false, 'America/Toronto', 'en'],
        ];
        yield 'system wins over both files' => [
            "APP_NAME=Base\nAPP_ENV=testing",
            "APP_NAME=Local\nAPP_LOCALE=en-GB\nAPP_DEBUG=yes",
            ['APP_NAME' => 'Server', 'APP_TIMEZONE' => 'UTC'],
            ['Server', Environment::Testing, true, 'UTC', 'en_GB'],
        ];
        yield 'interpolation before normalization' => [
            null,
            "APP_LOCALE=fr-ca\n" . 'APP_NAME="Maison ${APP_LOCALE}"',
            ['APP_LOCALE' => 'en-US'],
            ['Maison fr-ca', Environment::Production, false, 'America/Toronto', 'en_US'],
        ];
        yield 'accented name and normalized staging' => [
            null,
            "APP_NAME='  Maison Québec  '\nAPP_ENV=STAGING\nAPP_DEBUG=1",
            [],
            ['Maison Québec', Environment::Staging, true, 'America/Toronto', 'en'],
        ];
        yield 'local fallback ignores default file during interpolation' => [
            'APP_LOCALE=fr_CA',
            'APP_NAME=${APP_LOCALE:-Home}',
            [],
            ['Home', Environment::Production, false, 'America/Toronto', 'fr_CA'],
        ];
    }

    /**
     * Provide a disabled control for the observable effect of module loading.
     *
     * @return iterable<string, array{bool, string|null}>
     */
    public static function moduleStates(): iterable
    {
        yield 'enabled' => [true, 'Before'];
        yield 'registered but disabled' => [false, null];
    }

    /**
     * Resolve test files with an explicit environment to isolate the host process.
     *
     * @param array<string, string> $system
     */
    private function loadConfiguration(array $system): ApplicationConfig
    {
        $values = (new EnvironmentLoader())->load($this->directory, $system);

        return ApplicationConfig::fromEnvironment($values);
    }

    /**
     * Build the module registry and start the application through the real factory.
     */
    private function bootApplication(ContainerInterface $container, bool $enabled): void
    {
        $id = 'example.dashboard';
        $registry = ModuleRegistry::fromDefinitions(
            [new ModuleDefinition($id, DashboardModule::class, ModuleOrigin::Community)],
            $enabled ? [$id] : [],
        );

        $factory = $container->get(ApplicationFactory::class);
        $this->assertInstanceOf(ApplicationFactory::class, $factory);
        $factory->createRuntime($registry)->application->boot();
    }
}
