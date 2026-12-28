<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use App\Bootstrap;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Modules\EnvironmentProbeModule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies environment configuration loading during
 * standalone Skeleton application initialization.
 */
final class BootstrapEnvironmentTest extends TestCase
{
    private string $directory;
    private string $configurationDirectory;
    private string $configurationFile;
    private string $localEnvironment;
    private string $defaultEnvironment;

    /**
     * Community module configuration used to observe
     * application settings during bootstrap.
     */
    private const array PROBE_MODULES = [
        'example.environment' => [
            'class' => EnvironmentProbeModule::class,
            'origin' => ModuleOrigin::Community,
            'enabled' => true,
        ],
    ];

    /**
     * Create an isolated application directory containing the
     * default environment key declarations distributed by
     * the Skeleton.
     */
    protected function setUp(): void
    {
        parent::setUp();

        EnvironmentProbeModule::$loadedConfig = null;

        $this->directory = sys_get_temp_dir()
            . '/nomadrelay-bootstrap-'
            . bin2hex(random_bytes(8));

        $this->configurationDirectory = $this->directory . '/config';
        $this->configurationFile = $this->configurationDirectory . '/environment.php';

        $this->defaultEnvironment = $this->directory . '/.env';
        $this->localEnvironment = $this->directory . '/.env.local';

        $this->assertFileExists(
            dirname(__DIR__, 4) . '/packages/skeleton/config/environment.php'
        );

        $this->assertTrue(mkdir($this->directory, 0700));
        $this->assertTrue(mkdir($this->configurationDirectory, 0700));

        $this->assertTrue(
            copy(
                dirname(__DIR__, 4) . '/packages/skeleton/config/environment.php',
                $this->configurationFile
            )
        );
    }

    /**
     * Remove temporary application files and reset the module
     * fixture to prevent state leaking between tests.
     */
    protected function tearDown(): void
    {
        try {
            if (isset($this->defaultEnvironment) && is_file($this->defaultEnvironment)) {
                unlink($this->defaultEnvironment);
            }

            EnvironmentProbeModule::$loadedConfig = null;

            if (isset($this->localEnvironment) && is_file($this->localEnvironment)) {
                unlink($this->localEnvironment);
            }

            if (isset($this->configurationFile) && is_file($this->configurationFile)) {
                unlink($this->configurationFile);
            }

            if (isset($this->configurationDirectory) && is_dir($this->configurationDirectory)) {
                rmdir($this->configurationDirectory);
            }

            if (isset($this->directory) && is_dir($this->directory)) {
                rmdir($this->directory);
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Ensure invalid application settings from a local
     * environment file prevent application initialization.
     */
    public function testRejectsInvalidLocalEnvironmentDuringBootstrap(): void
    {
        $this->assertNotFalse(
            file_put_contents(
                $this->localEnvironment,
                'APP_TIMEZONE=Invalid/Zone'
            )
        );

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            InvalidConfigurationException::invalidTimezone()->getMessage()
        );

        new Bootstrap(
            modules: [],
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure independent Bootstrap instances retain their own
     * application configuration within the same PHP process.
     *
     * Both applications are constructed before either application
     * is booted to detect configuration leaking between instances.
     */
    public function testBootstrapInstancesKeepIndependentConfigurations(): void
    {
        $home = new Bootstrap(
            modules: self::PROBE_MODULES,
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'development',
                'APP_DEBUG' => 'true',
                'APP_LOCALE' => 'fr-CA',
            ],
        );

        $office = new Bootstrap(
            modules: self::PROBE_MODULES,
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_NAME' => 'NomadeOffice',
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_LOCALE' => 'en-GB',
            ],
        );

        $home->runtime->application->boot();

        $homeConfig = EnvironmentProbeModule::$loadedConfig;

        $this->assertInstanceOf(ApplicationConfig::class, $homeConfig);

        EnvironmentProbeModule::$loadedConfig = null;

        $office->runtime->application->boot();

        $officeConfig = EnvironmentProbeModule::$loadedConfig;

        $this->assertInstanceOf(ApplicationConfig::class, $officeConfig);

        $this->assertNotSame($homeConfig, $officeConfig);

        $this->assertSame('NomadeHome', $homeConfig->name);
        $this->assertSame('fr_CA', $homeConfig->locale);
        $this->assertTrue($homeConfig->debug);

        $this->assertSame('NomadeOffice', $officeConfig->name);
        $this->assertSame('en_GB', $officeConfig->locale);
        $this->assertFalse($officeConfig->debug);
    }

    /**
     * Ensure the application service provider receives resolved
     * environment values and the active module registry exactly
     * once during application initialization.
     */
    public function testRegistersApplicationServicesDuringBootstrap(): void
    {
        $this->assertNotFalse(
            file_put_contents(
                $this->localEnvironment,
                'APP_NAME=NomadeHome'
            )
        );

        $calls = 0;
        $receivedName = null;
        $moduleEnabled = null;

        $provider = static function (
            array $environment,
            ModuleRegistry $modules,
        ) use (&$calls, &$receivedName, &$moduleEnabled): array {
            $calls++;

            $receivedName = $environment['APP_NAME'] ?? null;
            $moduleEnabled = $modules->isEnabled('example.environment');

            return [];
        };

        new Bootstrap(
            modules: self::PROBE_MODULES,
            projectDirectory: $this->directory,
            systemEnvironment: [],
            serviceProvider: $provider,
        );

        $this->assertSame(1, $calls);
        $this->assertSame('NomadeHome', $receivedName);
        $this->assertTrue($moduleEnabled);
    }

    /**
     * Ensure environment sources are resolved according to Core
     * precedence rules before configuration is injected into
     * a community module.
     *
     * @param array<string, string> $systemEnvironment
     */
    #[DataProvider('environmentSourcePrecedence')]
    public function testInjectsConfigurationUsingEnvironmentSourcePrecedence(
        ?string $defaultContents,
        ?string $localContents,
        array $systemEnvironment,
        string $expectedName,
    ): void {
        if ($defaultContents !== null) {
            $this->assertNotFalse(
                file_put_contents(
                    $this->defaultEnvironment,
                    $defaultContents
                )
            );
        }

        if ($localContents !== null) {
            $this->assertNotFalse(
                file_put_contents(
                    $this->localEnvironment,
                    $localContents
                )
            );
        }

        $bootstrap = new Bootstrap(
            modules: self::PROBE_MODULES,
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $bootstrap->runtime->application->boot();

        $config = EnvironmentProbeModule::$loadedConfig;

        $this->assertInstanceOf(ApplicationConfig::class, $config);
        $this->assertSame($expectedName, $config->name);
    }

    /**
     * Provides environment source combinations and the application
     * name expected after resolving source precedence.
     *
     * A null file content indicates that the corresponding
     * environment file must not be created.
     *
     * @return iterable<string, array{
     *     ?string,
     *     ?string,
     *     array<string, string>,
     *     string
     * }>
     */
    public static function environmentSourcePrecedence(): iterable
    {
        yield 'Core defaults without environment files' => [
            null,
            null,
            [],
            'NomadRelay',
        ];

        yield 'default environment file only' => [
            'APP_NAME=Default',
            null,
            [],
            'Default',
        ];

        yield 'local environment file only' => [
            null,
            'APP_NAME=Local',
            [],
            'Local',
        ];

        yield 'local environment overrides default environment' => [
            'APP_NAME=Default',
            'APP_NAME=Local',
            [],
            'Local',
        ];

        yield 'system environment without environment files' => [
            null,
            null,
            ['APP_NAME' => 'System'],
            'System',
        ];

        yield 'system environment overrides both environment files' => [
            'APP_NAME=Default',
            'APP_NAME=Local',
            ['APP_NAME' => 'System'],
            'System',
        ];
    }
}
