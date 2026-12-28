<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Configuration;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Configuration\ApplicationConfig;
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
use Symfony\Component\Filesystem\Filesystem;

/**
 * Boot two independent projects in one PHP process using the same module ID.
 */
final class EnvironmentApplicationIsolationTest extends EnvironmentLoaderTestCase
{
    /**
     * Reuse the loader and container factory while keeping both applications alive.
     *
     * @param array{?string, array<string, string>, string, string, bool} $left
     * @param array{?string, array<string, string>, string, string, bool} $right
     */
    #[DataProvider('projectPairs')]
    public function testApplicationsKeepIndependentSettings(
        array $left,
        array $right,
        bool $reverseBoot,
    ): void {
        $filesystem = new Filesystem();
        $loader = new EnvironmentLoader();
        $factory = new ContainerFactory();
        $projects = [$left, $right];
        $id = 'example.dashboard';

        try {
            $build = function (int $index) use ($projects, $filesystem, $loader, $factory, $id): array {
                [$local, $system] = $projects[$index];
                $directory = $this->directory . DIRECTORY_SEPARATOR . $index;
                $filesystem->mkdir($directory, 0700);

                if ($local !== null) {
                    $filesystem->dumpFile($directory . DIRECTORY_SEPARATOR . '.env.local', $local);
                }

                $config = ApplicationConfig::fromEnvironment($loader->load($directory, $system));
                $container = $factory->create([ApplicationConfig::class => $config]);
                $registry = ModuleRegistry::fromDefinitions(
                    [new ModuleDefinition($id, DashboardModule::class, ModuleOrigin::Community)],
                    [$id],
                );

                $builder = $container->get(ApplicationFactory::class);
                $this->assertInstanceOf(ApplicationFactory::class, $builder);

                return [$builder->createRuntime($registry)->application, $container, $config];
            };

            [$apps[0], $containers[0], $configs[0]] = $build(0);
            [$apps[1], $containers[1], $configs[1]] = $build(1);

            $this->assertNotSame($containers[0], $containers[1]);
            $this->assertNotSame($apps[0], $apps[1]);
            $this->assertNotSame($configs[0], $configs[1]);

            [$first, $second] = $reverseBoot ? [1, 0] : [0, 1];
            $apps[$first]->boot();

            $modules = array_map(function (ContainerInterface $container): DashboardModule {
                $module = $container->get(DashboardModule::class);
                $this->assertInstanceOf(DashboardModule::class, $module);

                return $module;
            }, $containers);

            $this->assertSame($projects[$first][2], $modules[$first]->loadedApplicationName());
            $this->assertNull($modules[$second]->loadedApplicationName());
            $this->assertNotSame($modules[0], $modules[1]);
            $this->assertNotSame($modules[0]->dashboard, $modules[1]->dashboard);

            $apps[$second]->boot();

            foreach ($projects as $index => [, , $name, $locale, $debug]) {
                $container = $containers[$index];
                $module = $modules[$index];
                $config = $module->dashboard->config;

                $this->assertSame($module, $container->get(DashboardModule::class));
                $this->assertSame($module->dashboard, $container->get(DashboardService::class));
                $this->assertSame($configs[$index], $config);
                $this->assertSame($config, $container->get(ApplicationConfig::class));
                $this->assertSame($name, $module->loadedApplicationName());
                $this->assertSame($name, $config->name);
                $this->assertSame($locale, $config->locale);
                $this->assertSame($debug, $config->debug);
            }
        } finally {
            $filesystem->remove([$this->directory . '/0', $this->directory . '/1']);
        }
    }

    /**
     * Exercise both boot orders without changing the order of configuration loading.
     *
     * @return iterable<string, array{
     *     array{?string, array<string, string>, string, string, bool},
     *     array{?string, array<string, string>, string, string, bool},
     *     bool
     * }>
     */
    public static function projectPairs(): iterable
    {
        $home = [
            "APP_NAME=Maison\nAPP_LOCALE=fr-ca\nAPP_ENV=local\nAPP_DEBUG=1",
            [],
            'Maison',
            'fr_CA',
            true,
        ];
        $office = ["APP_NAME=Office\nAPP_LOCALE=en-GB", [], 'Office', 'en_GB', false];
        $defaults = [null, [], 'NomadRelay', 'en', false];
        $override = ['APP_NAME=Local', ['APP_NAME' => 'Server'], 'Server', 'en', false];

        $pairs = [
            'different local files' => [$home, $office],
            'missing file after local settings' => [$home, $defaults],
            'local settings after defaults' => [$defaults, $home],
            'explicit override stays local' => [$override, $office],
            'identical values in separate projects' => [$home, $home],
        ];

        foreach ($pairs as $label => [$left, $right]) {
            yield $label . ' A then B' => [$left, $right, false];
            yield $label . ' B then A' => [$left, $right, true];
        }
    }
}
