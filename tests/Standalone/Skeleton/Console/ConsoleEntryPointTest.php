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

    /**
     * Prepare the console executable and shared bootstrap files.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = new SkeletonWorkspace();

        $this->workspace->prepare();
        $this->workspace->prepareAutoloader();
        $this->workspace->copy('bootstrap/console.php');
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
     * Verifies that relay previews controller generation
     * inside an existing module without writing files.
     */
    public function testPreviewsControllerGenerationWithoutWritingFiles(): void
    {
        $this->workspace->copy('relay');
        $this->workspace->writeModuleConfiguration([]);

        $runner = new SkeletonProcessRunner($this->workspace);

        $this->createWeatherModule($runner);

        $result = $runner->run(
            'relay',
            [
                'make:controller',
                'Forecast',
                '--module=Weather',
                '--dry-run',
                '--no-ansi',
                '--no-interaction',
            ],
            environment: [],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);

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
        $this->workspace->copy('relay');
        $this->workspace->writeModuleConfiguration([]);

        $runner = new SkeletonProcessRunner($this->workspace);

        $this->createWeatherModule($runner);

        $result = $runner->run(
            'relay',
            [
                'make:controller',
                'Forecast',
                '--module=Weather',
                '--no-ansi',
                '--no-interaction',
            ],
            environment: [],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);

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

        $this->workspace->copy('relay');
        $this->workspace->configureStatusModule($enabled);

        $runner = new SkeletonProcessRunner($this->workspace);

        $result = $runner->run(
            'relay',
            [
                'module:list',
                '--no-ansi',
                '--no-interaction',
            ],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);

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
        $this->workspace->copy('relay');
        $this->workspace->writeModuleConfiguration([]);

        $runner = new SkeletonProcessRunner($this->workspace);

        $result = $runner->run(
            'relay',
            [
                'make:module',
                'Weather',
                ...$options,
                '--dry-run',
                '--no-ansi',
                '--no-interaction',
            ],
            environment: [],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);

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
        $this->workspace->copy('relay');
        $this->workspace->writeModuleConfiguration([]);

        $runner = new SkeletonProcessRunner($this->workspace);

        $result = $runner->run(
            'relay',
            [
                'make:module',
                'Weather',
                ...$options,
                '--no-ansi',
                '--no-interaction',
            ],
            environment: [],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);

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
        }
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
     * Creates a Weather HTTP module inside the isolated workspace
     * to provide an existing target for controller generation.
     */
    private function createWeatherModule(
        SkeletonProcessRunner $runner,
    ): void {
        $result = $runner->run(
            'relay',
            [
                'make:module',
                'Weather',
                '--http',
                '--no-ansi',
                '--no-interaction',
            ],
            environment: [],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );
    }
}
