<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Console;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the distributed Skeleton relay CLI entry point
 * using an isolated application workspace.
 */
final class ConsoleEntryPointTest extends TestCase
{
    private SkeletonWorkspace $workspace;
    private SkeletonProcessRunner $runner;

    /**
     * Prepare an isolated application workspace with the relay
     * CLI entry point, autoloader and process runner.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = new SkeletonWorkspace();

        $this->workspace->prepareConsole();
        $this->workspace->prepareAutoloader();
        $this->workspace->copy('relay');

        $this->runner = new SkeletonProcessRunner($this->workspace);
    }

    /**
     * Remove the isolated application workspace.
     */
    protected function tearDown(): void
    {
        $this->workspace->remove();

        parent::tearDown();
    }

    /**
     * Verifies that relay reports a missing required environment
     * variable without exposing a PHP stack trace.
     */
    public function testReportsMissingRequiredEnvironmentVariable(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $configuration = <<<'PHP'
        <?php

        declare(strict_types=1);

        use NomadRelay\Configuration\EnvironmentKeys;

        return new EnvironmentKeys(
            required: ['AUDIT_MISSING_KEY'],
            optional: [],
        );
        PHP;

        $this->workspace->writeEnvironmentConfiguration($configuration);

        $result = $this->runRelay(['module:list']);

        $this->assertRelayBootstrapFailed(
            $result,
            'Required environment variable "AUDIT_MISSING_KEY" is missing.',
        );
    }

    /**
     * Verifies that relay reports invalid environment file syntax
     * without exposing file contents or a PHP stack trace.
     */
    public function testReportsInvalidEnvironmentFileSyntax(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $this->workspace->writeEnvironmentFiles(
            local: "APP_NAME invalid-value\n",
        );

        $result = $this->runRelay(['module:list']);

        $this->assertRelayBootstrapFailed(
            $result,
            'Invalid syntax in environment file ".env.local".',
        );
    }

    /**
     * Verifies that relay reports undeclared environment variables
     * without exposing their values or a PHP stack trace.
     */
    public function testReportsUnknownEnvironmentVariable(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $this->workspace->writeEnvironmentFiles(
            local: "UNKNOWN_APPLICATION_KEY=private-test-value\n",
        );

        $result = $this->runRelay(['module:list']);

        $this->assertRelayBootstrapFailed(
            $result,
            'Unknown environment variable "UNKNOWN_APPLICATION_KEY" in ".env.local".',
        );

        $this->assertStringNotContainsString(
            'private-test-value',
            $result['stderr'],
            'Environment variable values must not appear in error messages.',
        );
    }

    /**
     * Verifies that relay reports an invalid environment configuration
     * return type without exposing a PHP stack trace.
     */
    public function testReportsInvalidEnvironmentConfigurationReturnType(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $configuration = "<?php\n\nreturn [];\n";

        $this->workspace->writeEnvironmentConfiguration($configuration);

        $result = $this->runRelay(['module:list']);

        $this->assertRelayBootstrapFailed(
            $result,
            'Environment configuration must return an EnvironmentKeys instance.',
        );;
    }

    /**
     * Verifies that running relay without arguments displays
     * the available Core and Toolkit commands.
     */
    public function testDisplaysAvailableCommandsWithoutArguments(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $result = $this->runRelay();
        $this->assertRelaySucceeded($result);

        $commands = [
            'module:list',
            'route:list',
            'diagnostic:run',
            'make:module',
            'make:controller',
        ];

        foreach ($commands as $command) {
            $this->assertStringContainsString(
                $command,
                $result['stdout'],
            );
        }
    }

    /**
     * Verifies that relay displays the application name and
     * development version configured by the console bootstrap.
     */
    public function testDisplaysApplicationVersion(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $result = $this->runRelay(['--version']);
        $this->assertRelaySucceeded($result);

        $this->assertSame(
            'NomadRelay Skeleton dev',
            trim($result['stdout']),
        );
    }

    /**
     * Verifies that relay previews controller generation
     * inside an existing module without writing files.
     */
    public function testPreviewsControllerGenerationWithoutWritingFiles(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $this->createWeatherModule();

        $result = $this->runRelay(['make:controller', 'Forecast', '--module=Weather', '--dry-run']);
        $this->assertRelaySucceeded($result);

        $expectedFile = 'src/Modules/Weather/Controller/ForecastController.php';

        $this->assertStringContainsString(
            $expectedFile,
            str_replace('\\', '/', $result['stdout']),
        );

        $this->assertFileDoesNotExist(
            $this->workspace->directory . '/' . $expectedFile,
        );
    }

    /**
     * Verifies that relay generates a controller inside an existing
     * module using the application's directory and namespace.
     */
    public function testGeneratesControllerInExistingModule(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $this->createWeatherModule();

        $result = $this->runRelay(['make:controller', 'Forecast', '--module=Weather']);
        $this->assertRelaySucceeded($result);

        $file = $this->workspace->directory
            . '/src/Modules/Weather/Controller/ForecastController.php';

        $this->assertFileExists($file);

        $contents = file_get_contents($file);

        $this->assertIsString($contents);

        $this->assertStringContainsString(
            'namespace App\\Modules\\Weather\\Controller;',
            $contents,
        );

        $this->assertStringContainsString(
            'class ForecastController',
            $contents,
        );
    }

    /**
     * Verifies that relay executes application-specific commands
     * declared in the isolated console configuration.
     */
    public function testExecutesCustomApplicationCommand(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $configuration = <<<'PHP'
        <?php

        declare(strict_types=1);

        use Symfony\Component\Console\Command\Command;
        use Symfony\Component\Console\Input\InputInterface;
        use Symfony\Component\Console\Output\OutputInterface;

        return [
            new class ('app:ping') extends Command {
                protected function execute(
                    InputInterface $input,
                    OutputInterface $output,
                ): int {
                    $output->writeln('Pong!');

                    return Command::SUCCESS;
                }
            },
        ];
        PHP;

        $this->workspace->writeConsoleConfiguration($configuration);

        $result = $this->runRelay(['app:ping']);
        $this->assertRelaySucceeded($result);

        $this->assertSame(
            'Pong!',
            trim($result['stdout']),
        );
    }

    /**
     * Verifies that relay refuses to overwrite an existing
     * controller and preserves its original contents.
     */
    public function testRefusesToOverwriteExistingController(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $this->createWeatherModule();

        $file = $this->workspace->directory
            . '/src/Modules/Weather/Controller/WeatherController.php';

        $this->assertFileExists($file);

        $originalContents = $this->writeCustomWeatherController($file);

        $result = $this->runRelay(['make:controller', 'Weather', '--module=Weather']);

        $this->assertSame(
            1,
            $result['exitCode'],
            $result['stdout'] . $result['stderr'],
        );

        $this->assertSame(
            $originalContents,
            file_get_contents($file),
            'An existing controller must never be overwritten.',
        );
    }

    /**
     * Verifies that an existing HTTP controller prevents partial
     * module generation and preserves application-owned files.
     */
    public function testRefusesPartialModuleGenerationOnControllerCollision(): void
    {
        $this->workspace->writeModuleConfiguration([]);

        $directory = $this->workspace->directory
            . '/src/Modules/Weather';

        $moduleFile = $directory . '/WeatherModule.php';
        $controllerFile = $directory
            . '/Controller/WeatherController.php';

        $this->assertTrue(
            mkdir($directory . '/Controller', 0777, true),
        );

        $originalContents = $this->writeCustomWeatherController($controllerFile);

        $this->assertFileDoesNotExist($moduleFile);

        $result = $this->runRelay(['make:module', 'Weather', '--http']);

        $this->assertSame(
            1,
            $result['exitCode'],
            $result['stdout'] . $result['stderr'],
        );

        $this->assertFileDoesNotExist(
            $moduleFile,
            'A collision must prevent partial module generation.',
        );

        $this->assertSame(
            $originalContents,
            file_get_contents($controllerFile),
            'An existing controller must remain unchanged.',
        );
    }

    /**
     * Verifies that the relay CLI uses the module configuration
     * supplied by the shared application bootstrap.
     *
     * @param bool $enabled Whether the status module is enabled.
     * @param string $expectedState Expected module activation state.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testRelayEntryPointUsesSharedModuleConfiguration(
        bool $enabled,
        string $expectedState,
    ): void {
        $this->assertFileExists(
            dirname(__DIR__, 4) . '/packages/skeleton/relay',
            'The Skeleton must provide a relay CLI entry point.'
        );

        $this->workspace->configureStatusModule($enabled);

        $result = $this->runRelay(['module:list']);
        $this->assertRelaySucceeded($result);

        $this->assertMatchesRegularExpression(
            '/nomadrelay\.status\s+built-in\s+' . $expectedState . '\b/',
            $result['stdout'],
        );
    }

    /**
     * Verifies that relay previews module generation without
     * creating application source files.
     *
     * @param list<string> $options Module generation options.
     * @param list<string> $expectedFiles Expected destination paths.
     */
    #[DataProvider('moduleGenerationProvider')]
    public function testPreviewsModuleGenerationWithoutWritingFiles(
        array $options,
        array $expectedFiles,
    ): void {
        $this->workspace->writeModuleConfiguration([]);

        $result = $this->runRelay(['make:module', 'Weather', ...$options, '--dry-run']);
        $this->assertRelaySucceeded($result);

        $output = str_replace('\\', '/', $result['stdout']);

        foreach ($expectedFiles as $file) {
            $this->assertStringContainsString(
                $file,
                $output,
            );
        }

        $this->assertDirectoryDoesNotExist(
            $this->workspace->directory . '/src/Modules/Weather',
            'Dry-run mode must not create the module directory.'
        );
    }

    /**
     * Verifies that relay generates module files within the
     * application workspace using the configured PSR-4 namespace.
     *
     * @param list<string> $options Module generation options.
     * @param list<string> $expectedFiles Expected destination paths.
     */
    #[DataProvider('moduleGenerationProvider')]
    public function testGeneratesModuleFilesInApplicationWorkspace(
        array $options,
        array $expectedFiles,
    ): void {
        $this->workspace->writeModuleConfiguration([]);

        $expectsHttp = in_array('--http', $options, true);
        $expectsAttributes = in_array('--attributes', $options, true);

        $result = $this->runRelay(['make:module', 'Weather', ...$options]);

        $this->assertRelaySucceeded($result);

        foreach ($expectedFiles as $file) {
            $path = $this->workspace->directory . '/' . $file;

            $this->assertFileExists(
                $path,
                "Expected generated file: $file"
            );

            $contents = file_get_contents($path);

            $this->assertIsString($contents);

            $namespace = str_contains($file, '/Controller/')
                ? 'App\\Modules\\Weather\\Controller'
                : 'App\\Modules\\Weather';

            $this->assertStringContainsString(
                "namespace $namespace;",
                $contents,
                "Unexpected namespace in generated file: $file"
            );

            if ($expectsHttp && str_ends_with($file, 'WeatherModule.php')) {
                $this->assertHttpModuleRoutingStrategy(
                    $contents,
                    $expectsAttributes,
                );
            }
        }
    }

    /**
     * Verifies that relay lists only the routes exposed
     * by enabled application modules.
     *
     * @param bool $enabled Whether the status module is enabled.
     * @param string $expectedState Expected module activation state.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testRouteListReflectsModuleActivationState(
        bool $enabled,
        string $expectedState,
    ): void {
        $this->workspace->configureStatusModule($enabled);

        $result = $this->runRelay(['route:list']);
        $this->assertRelaySucceeded($result);

        if ($enabled) {
            $this->assertStringContainsString(
                '/api/status',
                $result['stdout'],
                "Expected the status route when the module is $expectedState.",
            );
        } else {
            $this->assertStringNotContainsString(
                '/api/status',
                $result['stdout'],
                "Unexpected status route when the module is $expectedState.",
            );
        }
    }

    /**
     * Verifies that relay executes routing diagnostics
     * regardless of the status module activation state.
     *
     * @param bool $enabled Whether the status module is enabled.
     * @param string $expectedState Expected module activation state.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testRunsRoutingDiagnostics(
        bool $enabled,
        string $expectedState,
    ): void {
        $this->workspace->configureStatusModule($enabled);

        $result = $this->runRelay(['diagnostic:run']);
        $this->assertRelaySucceeded($result);

        $this->assertStringContainsString(
            'route.conflicts.none',
            $result['stdout'],
            "Expected no route conflicts when the status module is $expectedState.",
        );
    }

    /**
     * Provides the expected status module activation states.
     *
     * @return iterable<string, array{bool, string}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled status module' => [
            true,
            'enabled',
        ];

        yield 'disabled status module' => [
            false,
            'disabled',
        ];
    }

    /**
     * Provides supported module generation options and
     * their expected destination files.
     *
     * @return iterable<string, array{list<string>, list<string>}>
     */
    public static function moduleGenerationProvider(): iterable
    {
        yield 'basic community module' => [
            [],
            [
                'src/Modules/Weather/WeatherModule.php',
            ],
        ];

        yield 'HTTP community module' => [
            ['--http'],
            [
                'src/Modules/Weather/WeatherModule.php',
                'src/Modules/Weather/Controller/WeatherController.php',
            ],
        ];

        yield 'HTTP community module with route attributes' => [
            ['--http', '--attributes'],
            [
                'src/Modules/Weather/WeatherModule.php',
                'src/Modules/Weather/Controller/WeatherController.php',
            ],
        ];
    }

    /**
     * Run relay in an isolated environment. Preserve a bare invocation
     * when testing the default command list without arguments.
     *
     * @param list<string> $arguments Command name and optional arguments.
     * @return array{exitCode: int, stdout: string, stderr: string}
     */
    private function runRelay(array $arguments = []): array
    {
        if ($arguments !== []) {
            $arguments[] = '--no-ansi';
            $arguments[] = '--no-interaction';
        }

        return $this->runner->run('relay', $arguments, environment: []);
    }

    /**
     * Verify successful execution and an empty error stream.
     *
     * @param array{exitCode: int, stdout: string, stderr: string} $result Process output.
     */
    private function assertRelaySucceeded(array $result): void
    {
        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stdout'] . $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);
    }

    /**
     * Verify that relay reports a bootstrap failure through
     * the standard error stream without exposing a stack trace.
     *
     * @param array{exitCode: int, stdout: string, stderr: string} $result Process output.
     * @param string $expectedMessage Expected error message without the CLI prefix.
     */
    private function assertRelayBootstrapFailed(
        array $result,
        string $expectedMessage,
    ): void {
        $this->assertSame(
            1,
            $result['exitCode'],
            'A bootstrap failure must return exit code 1.',
        );

        $this->assertSame('', $result['stdout']);

        $this->assertSame(
            '[ERROR] ' . $expectedMessage,
            trim($result['stderr']),
        );
    }

    /**
     * Verify that the generated HTTP module uses the requested
     * routing strategy.
     *
     * @param string $contents Generated HTTP module source code.
     * @param bool $expectsAttributes Whether controller discovery is expected.
     */
    private function assertHttpModuleRoutingStrategy(
        string $contents,
        bool $expectsAttributes,
    ): void {
        if ($expectsAttributes) {
            $this->assertStringContainsString(
                '#[DiscoverControllers]',
                $contents,
                'Attribute-based HTTP modules must enable controller discovery.',
            );

            $this->assertStringContainsString(
                'extends AbstractHttpModule',
                $contents,
            );

            return;
        }

        $this->assertStringContainsString(
            'RoutesProviderInterface',
            $contents,
            'Explicit HTTP modules must provide their routes.',
        );

        $this->assertStringNotContainsString(
            '#[DiscoverControllers]',
            $contents,
        );
    }

    /**
     * Creates a Weather HTTP module inside the isolated workspace
     * to provide an existing target for controller generation.
     */
    private function createWeatherModule(): void
    {
        $result = $this->runRelay(['make:module', 'Weather', '--http']);

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );
    }

    /**
     * Write a custom Weather controller into the isolated workspace
     * to verify that generation preserves application-owned files.
     *
     * @param string $file Absolute path to the controller file.
     *
     * @return string Original contents used for integrity assertions.
     */
    private function writeCustomWeatherController(string $file): string
    {
        $contents = <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace App\Modules\Weather\Controller;

        final class WeatherController
        {
            // Custom application implementation.
        }
        PHP;

        $this->assertSame(
            strlen($contents),
            file_put_contents($file, $contents),
        );

        return $contents;
    }
}
