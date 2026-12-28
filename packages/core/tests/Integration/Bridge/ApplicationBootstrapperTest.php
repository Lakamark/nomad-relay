<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Bridge;

use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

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
}
