<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Configuration;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\Environment;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Tests\Fixtures\Configuration\DashboardService;
use NomadRelay\Tests\Unit\Configuration\Environment\EnvironmentLoaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Exercise explicit registration of a resolved configuration in the Core container.
 */
final class EnvironmentContainerIntegrationTest extends EnvironmentLoaderTestCase
{
    /**
     * A later file edit must not replace the object supplied at container creation,
     * even when no service has been resolved yet.
     */
    public function testLazyResolutionKeepsTheRegisteredSnapshot(): void
    {
        $this->writeEnvironmentFile('.env.local', 'APP_NAME=First');
        $config = $this->resolveConfiguration([]);
        $container = new ContainerFactory()->create([ApplicationConfig::class => $config]);

        $this->writeEnvironmentFile('.env.local', 'APP_NAME=Second');
        $this->assertSame('Second', $this->resolveConfiguration([])->name);

        $service = $container->get(DashboardService::class);
        $this->assertInstanceOf(DashboardService::class, $service);
        $this->assertSame($config, $service->config);
        $this->assertSame('First', $service->applicationName());
    }

    /**
     * Registering one existing object twice must preserve the caller's choice.
     */
    public function testExplicitlySharedConfigurationRetainsIdentityAcrossContainers(): void
    {
        $config = $this->resolveConfiguration(['APP_NAME' => 'Shared']);
        $factory = new ContainerFactory();
        $definitions = [ApplicationConfig::class => $config];
        $first = $factory->create($definitions);
        $second = $factory->create($definitions);

        $this->assertNotSame($first, $second);
        $this->assertSame($config, $first->get(ApplicationConfig::class));
        $this->assertSame($config, $second->get(ApplicationConfig::class));
    }

    /**
     * Verify the actual object identity regardless of which dependency is requested first.
     *
     * @param array<string, string> $system
     * @param array{string, Environment, bool, string, string} $expected
     */
    #[DataProvider('registrationCases')]
    public function testSharesResolvedConfiguration(
        ?string $defaults,
        ?string $local,
        array $system,
        array $expected,
        bool $serviceFirst,
    ): void {
        if ($defaults !== null) {
            $this->writeEnvironmentFile('.env', $defaults);
        }

        if ($local !== null) {
            $this->writeEnvironmentFile('.env.local', $local);
        }

        $config = $this->resolveConfiguration($system);
        $container = new ContainerFactory()->create([ApplicationConfig::class => $config]);

        if ($serviceFirst) {
            $service = $container->get(DashboardService::class);
            $direct = $container->get(ApplicationConfig::class);
        } else {
            $direct = $container->get(ApplicationConfig::class);
            $service = $container->get(DashboardService::class);
        }

        $this->assertInstanceOf(DashboardService::class, $service);
        $this->assertSame($config, $direct);
        $this->assertSame($config, $service->config);
        $this->assertSame($config, $container->get(ApplicationConfig::class));

        [$name, $environment, $debug, $timezone, $locale] = $expected;
        $this->assertSame($name, $service->applicationName());
        $this->assertSame($environment, $service->config->environment);
        $this->assertSame($debug, $service->config->debug);
        $this->assertSame($timezone, $service->config->timezone->getName());
        $this->assertSame($locale, $service->config->locale);
    }

    /**
     * Run every source combination in both resolution orders.
     *
     * @return iterable<string, array{?string, ?string, array<string, string>,
     *     array{string, Environment, bool, string, string}, bool}>
     */
    public static function registrationCases(): iterable
    {
        $cases = [
            'explicit defaults' => [
                null,
                null,
                [],
                ['NomadRelay', Environment::Production, false, 'America/Toronto', 'en'],
            ],
            'default file only' => [
                "APP_NAME=Base\nAPP_ENV=testing\nAPP_DEBUG=yes",
                null,
                [],
                ['Base', Environment::Testing, true, 'America/Toronto', 'en'],
            ],
            'personal file only' => [
                null,
                "APP_NAME=NomadeHome\nAPP_LOCALE=fr-ca",
                [],
                ['NomadeHome', Environment::Production, false, 'America/Toronto', 'fr_CA'],
            ],
            'explicit system only' => [
                null,
                null,
                ['APP_ENV' => ' LOCAL ', 'APP_NAME' => '  Maison  ', 'APP_DEBUG' => 'on'],
                ['Maison', Environment::Local, true, 'America/Toronto', 'en'],
            ],
            'local overrides default' => [
                "APP_NAME=Default\nAPP_TIMEZONE=UTC\nAPP_ENV=development",
                "APP_NAME=Local\nAPP_DEBUG=1",
                [],
                ['Local', Environment::Development, true, 'UTC', 'en'],
            ],
            'all sources contribute' => [
                "APP_NAME=Default\nAPP_ENV=staging\nAPP_TIMEZONE=Europe/Paris",
                "APP_NAME=Local\nAPP_DEBUG=true\nAPP_LOCALE=EN-us",
                ['APP_NAME' => 'Server', 'APP_DEBUG' => '0'],
                ['Server', Environment::Staging, false, 'Europe/Paris', 'en_US'],
            ],
            'production override disables debug' => [
                "APP_ENV=local\nAPP_DEBUG=true",
                'APP_NAME=Dashboard',
                ['APP_ENV' => 'production', 'APP_DEBUG' => 'off'],
                ['Dashboard', Environment::Production, false, 'America/Toronto', 'en'],
            ],
            'file interpolation before system override' => [
                "APP_LOCALE=fr-ca\n" . 'APP_NAME=Home-${APP_LOCALE}',
                null,
                ['APP_LOCALE' => 'en-gb'],
                ['Home-fr-ca', Environment::Production, false, 'America/Toronto', 'en_GB'],
            ],
        ];

        foreach ($cases as $label => [$defaults, $local, $system, $expected]) {
            yield "$label configuration first" => [$defaults, $local, $system, $expected, false];
            yield "$label service first" => [$defaults, $local, $system, $expected, true];
        }
    }


    /**
     * Create the typed settings without consulting the machine's process environment.
     *
     * @param array<string, string> $system
     */
    private function resolveConfiguration(array $system): ApplicationConfig
    {
        $values = new EnvironmentLoader()->load($this->directory, $system);

        return ApplicationConfig::fromEnvironment($values);
    }
}
