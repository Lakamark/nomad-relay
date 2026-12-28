<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Bridge;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Exception\Bridge\ReservedServiceOverrideException;
use NomadRelay\Exception\Bridge\InvalidApplicationFactoryException;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Tests\Fixtures\Bridge\ConflictingApplicationProvider;
use NomadRelay\Tests\Fixtures\Bridge\DashboardApplicationProvider;
use NomadRelay\Tests\Fixtures\Bridge\WeatherApplicationProvider;
use NomadRelay\Tests\Fixtures\Configuration\DashboardModule;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use NomadRelay\Tests\Support\ConsoleTools;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SensitiveParameterValue;
use stdClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

/**
 * Verifies application runtime construction through the optional bridge.
 */
final class ApplicationBootstrapperTest extends TestCase
{
    private string $directory;

    /**
     * Creates an isolated application directory for each test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . '/nomadrelay-bridge-'
            . bin2hex(random_bytes(8));

        $this->assertTrue(mkdir($this->directory, 0700));
    }

    /**
     * Removes temporary environment files and the application directory.
     */
    protected function tearDown(): void
    {
        try {
            if (isset($this->directory) && is_dir($this->directory)) {
                foreach (['.env', '.env.local'] as $filename) {
                    $path = $this->directory . '/' . $filename;

                    if (is_file($path)) {
                        unlink($path);
                    }
                }

                rmdir($this->directory);
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Verifies that a minimal application can be constructed without
     * configuration files, registered modules or a custom provider.
     */
    public function testCreatesMinimalApplicationRuntime(): void
    {
        $bootstrapper = new ApplicationBootstrapper();

        $runtime = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame([], $runtime->router->routes());
    }

    /**
     * Verifies that runtime construction fails when a required
     * application-specific environment variable is missing.
     */
    public function testRejectsMissingRequiredEnvironmentVariable(): void
    {
        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
        );

        $bootstrapper = new ApplicationBootstrapper();

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable "WEATHER_API_KEY" is missing.'
        );

        $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
            environmentKeys: $keys,
        );
    }

    /**
     * Verifies that invalid module configuration prevents
     * application runtime construction.
     */
    public function testRejectsInvalidModuleConfiguration(): void
    {
        $modules = [
            'lakamark.status' => [
                'class' => AttributedHttpModule::class,
                'origin' => ModuleOrigin::Community,
                'enabled' => 'false',
            ],
        ];

        $bootstrapper = new ApplicationBootstrapper();

        $this->expectException(
            InvalidModuleDefinitionException::class
        );

        $this->expectExceptionMessage(
            'Module lakamark.status requires a boolean enabled flag.'
        );

        $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
            modules: $modules,
        );
    }

    /**
     * Verifies that a shared bootstrapper creates independent runtimes
     * with isolated environment values, services and module states.
     */
    public function testCreatesIndependentApplicationRuntimes(): void
    {
        $bootstrapper = new ApplicationBootstrapper();

        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
            optional: ['WEATHER_LOCATION'],
        );

        $provider = new WeatherApplicationProvider();

        $modules = [
            'lakamark.weather' => [
                'class' => AttributedHttpModule::class,
                'origin' => ModuleOrigin::Community,
                'enabled' => true,
            ],
        ];

        $first = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => 'demo-first',
                'WEATHER_LOCATION' => 'Montreal',
            ],
            environmentKeys: $keys,
            modules: $modules,
            provider: $provider,
        );

        $this->assertSame(
            'Montreal',
            $first->router->handle(
                Request::create('/api/status', 'GET')
            )->getContent()
        );

        $second = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => 'demo-second',
                'WEATHER_LOCATION' => 'Paris',
            ],
            environmentKeys: $keys,
            modules: $modules,
            provider: $provider,
        );

        $this->assertSame(
            'Paris',
            $second->router->handle(
                Request::create('/api/status', 'GET')
            )->getContent()
        );

        $modules['lakamark.weather']['enabled'] = false;

        $third = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => 'demo-third',
                'WEATHER_LOCATION' => 'Quebec',
            ],
            environmentKeys: $keys,
            modules: $modules,
            provider: $provider,
        );

        $this->assertSame(
            404,
            $third->router->handle(
                Request::create('/api/status', 'GET')
            )->getStatusCode()
        );

        $this->assertSame(
            'Montreal',
            $first->router->handle(
                Request::create('/api/status', 'GET')
            )->getContent()
        );

        $this->assertSame(
            'Paris',
            $second->router->handle(
                Request::create('/api/status', 'GET')
            )->getContent()
        );
    }

    /**
     * Verifies that the application configuration resolved by the
     * bridge is injected into services consumed by enabled modules.
     *
     * @param string $applicationName Expected application name.
     */
    #[DataProvider('applicationConfigurationProvider')]
    public function testInjectsResolvedApplicationConfigurationIntoModule(
        string $applicationName,
    ): void {
        $provider = new DashboardApplicationProvider();

        $modules = [
            'community.dashboard' => [
                'class' => DashboardModule::class,
                'origin' => ModuleOrigin::Community,
                'enabled' => true,
            ],
        ];

        $bootstrapper = new ApplicationBootstrapper();

        $runtime = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_NAME' => $applicationName,
            ],
            modules: $modules,
            provider: $provider,
        );

        $module = $provider->module();

        $this->assertNotNull($module);

        $this->assertNull(
            $module->loadedApplicationName(),
            'The module must not be booted during runtime construction.'
        );

        $runtime->application->boot();

        $this->assertSame(
            $applicationName,
            $module->loadedApplicationName(),
            'The module must receive the resolved application configuration.'
        );
    }

    /**
     * Verifies that HTTP routing and the module listing command
     * reflect the same application module configuration.
     */
    public function testSharesModuleConfigurationBetweenHttpAndConsole(): void
    {
        $modules = [
            'community.weather' => [
                'class' => AttributedHttpModule::class,
                'origin' => ModuleOrigin::Community,
                'enabled' => true,
            ],
            'community.clock' => [
                'class' => TestModule::class,
                'origin' => ModuleOrigin::Community,
                'enabled' => false,
            ],
        ];

        $bootstrapper = new ApplicationBootstrapper();

        $runtime = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
            modules: $modules,
        );

        $this->assertNotNull($runtime->modules);

        $this->assertSame(
            ['test.status'],
            array_column($runtime->router->routes(), 'name'),
        );

        $console = new ConsoleFactory()->create(
            name: 'NomadRelay',
            version: 'dev',
            commands: [
                new ModuleListCommand($runtime->modules),
            ],
        );

        $tester = new ConsoleTools()->createApplicationTester($console);

        $statusCode = $tester->run(
            ['command' => 'module:list'],
            [
                'interactive' => false,
                'decorated' => false,
            ],
        );

        $this->assertSame(Command::SUCCESS, $statusCode);

        $output = $tester->getDisplay(true);

        $this->assertMatchesRegularExpression(
            '/community\.weather\s+community\s+enabled/',
            $output,
        );

        $this->assertMatchesRegularExpression(
            '/community\.clock\s+community\s+disabled/',
            $output,
        );
    }

    /**
     * Verifies that sensitive bootstrap arguments are redacted
     * from exception traces when argument collection is enabled.
     */
    public function testRedactsSensitiveBootstrapArgumentsFromExceptionTrace(): void
    {
        $provider = new ConflictingApplicationProvider(
            definition: 'nomadrelay-private-provider-value',
        );

        $bootstrapper = new ApplicationBootstrapper();

        $previous = ini_set('zend.exception_ignore_args', '0');

        $this->assertNotFalse($previous);

        try {
            $bootstrapper->createRuntime(
                projectDirectory: $this->directory,
                systemEnvironment: [
                    'APP_NAME' => 'NomadeHome',
                ],
                environmentKeys: new EnvironmentKeys(),
                modules: [],
                provider: $provider,
            );
        } catch (ReservedServiceOverrideException $exception) {
            foreach ($exception->getTrace() as $frame) {
                if (
                    ($frame['class'] ?? null) !== ApplicationBootstrapper::class
                    || $frame['function'] !== 'createRuntime'
                ) {
                    continue;
                }

                if (!isset($frame['args'])) {
                    $this->fail(
                        'Bootstrap exception traces must contain arguments when argument collection is enabled.'
                    );
                }

                $arguments = $frame['args'];

                $this->assertTrue(
                    ($arguments[1] ?? null) instanceof SensitiveParameterValue,
                    'System environment values must be redacted from exception traces.'
                );

                $this->assertTrue(
                    ($arguments[4] ?? null) instanceof SensitiveParameterValue,
                    'Application providers must be redacted from exception traces.'
                );

                return;
            }

            $this->fail('The application bootstrapper trace frame was not found.');
        } finally {
            ini_set('zend.exception_ignore_args', $previous);
        }

        $this->fail('The conflicting provider must trigger an exception.');
    }

    /**
     * Verifies that invalid environment settings are rejected
     * during application runtime construction.
     *
     * @param string|null $filename Optional environment filename.
     * @param array<string, string> $systemEnvironment Explicit system values.
     */
    #[DataProvider('invalidEnvironmentSourceProvider')]
    public function testRejectsInvalidEnvironmentDuringRuntimeConstruction(
        ?string $filename,
        array $systemEnvironment,
    ): void {
        if ($filename !== null) {
            $contents = "APP_TIMEZONE=Invalid/Timezone\n";

            $this->assertSame(
                strlen($contents),
                file_put_contents(
                    $this->directory . '/' . $filename,
                    $contents
                )
            );
        }

        $bootstrapper = new ApplicationBootstrapper();

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageMatches('/^APP_TIMEZONE\b/');

        $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );
    }

    /**
     * Verifies that only enabled application modules contribute
     * HTTP routes to the application runtime.
     *
     * @param bool $enabled Initial module activation state.
     * @param list<string> $expectedRoutes Expected route names.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testExposesRoutesFromEnabledModules(
        bool $enabled,
        array $expectedRoutes,
    ): void {
        $modules = [
            'lakamark.status' => [
                'class' => AttributedHttpModule::class,
                'origin' => ModuleOrigin::Community,
                'enabled' => $enabled,
            ],
        ];

        $bootstrapper = new ApplicationBootstrapper();

        $runtime = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
            modules: $modules,
        );

        $this->assertSame(
            $expectedRoutes,
            array_column($runtime->router->routes(), 'name')
        );
    }

    /**
     * Verifies that application providers receive resolved environment
     * values and can register services consumed by enabled modules.
     *
     * @param string|null $localLocation Optional local weather location.
     * @param array<string, string> $systemEnvironment Explicit system values.
     * @param string $expectedLocation Expected HTTP response content.
     */
    #[DataProvider('applicationServiceProviderDataProvider')]
    public function testRegistersApplicationServicesDuringBootstrap(
        ?string $localLocation,
        array $systemEnvironment,
        string $expectedLocation,
    ): void {
        if ($localLocation !== null) {
            $contents = "WEATHER_LOCATION=$localLocation\n";

            $this->assertSame(
                strlen($contents),
                file_put_contents(
                    $this->directory . '/.env.local',
                    $contents
                )
            );
        }

        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
            optional: ['WEATHER_LOCATION'],
        );

        $modules = [
            'lakamark.weather' => [
                'class' => AttributedHttpModule::class,
                'origin' => ModuleOrigin::Community,
                'enabled' => true,
            ],
        ];

        $bootstrapper = new ApplicationBootstrapper();

        $runtime = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
            environmentKeys: $keys,
            modules: $modules,
            provider: new WeatherApplicationProvider(),
        );

        $request = Request::create('/api/status', 'GET');

        $response = $runtime->router->handle($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($expectedLocation, $response->getContent());
    }

    /**
     * Verifies that reserved application configuration definitions
     * are rejected regardless of their supplied value.
     *
     * @param mixed $definition Conflicting service definition.
     */
    #[DataProvider('reservedConfigurationDefinitionProvider')]
    public function testRejectsApplicationConfigurationOverride(
        mixed $definition,
    ): void {
        $bootstrapper = new ApplicationBootstrapper();

        $this->expectException(ReservedServiceOverrideException::class);

        $this->expectExceptionMessage(sprintf(
            'Application providers cannot override the reserved service "%s".',
            ApplicationConfig::class,
        ));

        $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
            provider: new ConflictingApplicationProvider($definition),
        );
    }

    /**
     * Verifies that an incompatible application factory definition
     * prevents runtime construction.
     *
     * @param mixed $definition Invalid application factory definition.
     */
    #[DataProvider('invalidApplicationFactoryProvider')]
    public function testRejectsIncompatibleApplicationFactory(
        mixed $definition,
    ): void {
        $provider = new ConflictingApplicationProvider(
            definition: $definition,
            serviceId: ApplicationFactory::class,
        );

        $bootstrapper = new ApplicationBootstrapper();

        $this->expectException(InvalidApplicationFactoryException::class);

        $this->expectExceptionMessageIs(
            'The container must provide an ApplicationFactory instance.'
        );

        $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
            provider: $provider,
        );
    }

    /**
     * Verifies that bridge exceptions do not disclose sensitive
     * service definition values in their messages.
     *
     * @param string $serviceId Conflicting service identifier.
     * @param class-string<Throwable> $expectedException Expected exception type.
     */
    #[DataProvider('sensitiveServiceDefinitionProvider')]
    public function testDoesNotExposeSensitiveServiceDefinitionValues(
        string $serviceId,
        string $expectedException,
    ): void {
        $sensitiveValue = 'nomadrelay-private-test-value';

        $provider = new ConflictingApplicationProvider(
            definition: $sensitiveValue,
            serviceId: $serviceId,
        );

        $bootstrapper = new ApplicationBootstrapper();

        try {
            $bootstrapper->createRuntime(
                projectDirectory: $this->directory,
                systemEnvironment: [],
                provider: $provider,
            );
        } catch (Throwable $exception) {
            $this->assertInstanceOf(
                $expectedException,
                $exception,
            );

            $this->assertStringNotContainsString(
                $sensitiveValue,
                $exception->getMessage(),
                'Bridge exceptions must not disclose sensitive service values.'
            );

            return;
        }

        $this->fail('The bridge must reject the conflicting service definition.');
    }

    /**
     * Provides invalid environment values from each supported source.
     *
     * @return iterable<string, array{
     *     string|null,
     *     array<string, string>
     * }>
     */
    public static function invalidEnvironmentSourceProvider(): iterable
    {
        yield 'invalid default environment file' => [
            '.env',
            [],
        ];

        yield 'invalid local environment file' => [
            '.env.local',
            [],
        ];

        yield 'invalid system environment' => [
            null,
            [
                'APP_TIMEZONE' => 'Invalid/Timezone',
            ],
        ];
    }

    /**
     * Provides module activation states and their expected
     * contributions to application routing.
     *
     * @return iterable<string, array{bool, list<string>}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled module exposes its routes' => [
            true,
            ['test.status'],
        ];

        yield 'disabled module exposes no routes' => [
            false,
            [],
        ];
    }

    /**
     * Provides weather configuration scenarios covering local values,
     * system overrides and application-specific fallback values.
     *
     * @return iterable<string, array{
     *     string|null,
     *     array<string, string>,
     *     string
     * }>
     */
    public static function applicationServiceProviderDataProvider(): iterable
    {
        yield 'location from local environment' => [
            'Montreal',
            [
                'WEATHER_API_KEY' => 'demo-key',
            ],
            'Montreal',
        ];

        yield 'system location overrides local environment' => [
            'Montreal',
            [
                'WEATHER_API_KEY' => 'demo-key',
                'WEATHER_LOCATION' => 'Paris',
            ],
            'Paris',
        ];

        yield 'provider fallback without optional location' => [
            null,
            [
                'WEATHER_API_KEY' => 'demo-key',
            ],
            'Quebec',
        ];
    }

    /**
     * Provides conflicting definitions for the reserved
     * application configuration service.
     *
     * @return iterable<string, array{mixed}>
     */
    public static function reservedConfigurationDefinitionProvider(): iterable
    {
        yield 'application configuration instance' => [
            ApplicationConfig::fromEnvironment([
                'APP_NAME' => 'OverriddenApplication',
            ]),
        ];

        yield 'null service definition' => [
            null,
        ];
    }

    /**
     * Provides application names distinct from the Core default
     * to detect missing configuration injection.
     *
     * @return iterable<string, array{string}>
     */
    public static function applicationConfigurationProvider(): iterable
    {
        yield 'custom application name' => [
            'NomadeHome',
        ];

        yield 'alternative application name' => [
            'WeatherDashboard',
        ];
    }

    /**
     * Provides incompatible application factory definitions.
     *
     * @return iterable<string, array{mixed}>
     */
    public static function invalidApplicationFactoryProvider(): iterable
    {
        yield 'incompatible object' => [
            new stdClass(),
        ];

        yield 'string instead of application factory' => [
            'invalid-factory',
        ];

        yield 'boolean instead of application factory' => [
            false,
        ];

        yield 'integer instead of application factory' => [
            42,
        ];

        yield 'null instead of application factory' => [
            null,
        ];
    }

    /**
     * Provides service conflicts that must preserve confidentiality.
     *
     * @return iterable<string, array{
     *     string,
     *     class-string<Throwable>
     * }>
     */
    public static function sensitiveServiceDefinitionProvider(): iterable
    {
        yield 'sensitive reserved configuration definition' => [
            ApplicationConfig::class,
            ReservedServiceOverrideException::class,
        ];

        yield 'sensitive incompatible application factory' => [
            ApplicationFactory::class,
            InvalidApplicationFactoryException::class,
        ];
    }
}
