<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Monorepo\Tests\Standalone\Skeleton\Fixtures\Modules\EnvironmentProbeModule;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies environment configuration through the shared
 * application bootstrap distributed with the Skeleton.
 */
final class ApplicationBootstrapEnvironmentTest extends TestCase
{
    /**
     * Verifies that two applications initialized within the same
     * PHP process receive independent application configurations.
     */
    public function testApplicationRuntimesKeepIndependentConfigurations(): void
    {
        $home = new SkeletonWorkspace();
        $office = new SkeletonWorkspace();

        try {
            $modules = [
                'example.environment' => [
                    'class' => EnvironmentProbeModule::class,
                    'origin' => ModuleOrigin::Community,
                    'enabled' => true,
                ],
            ];

            $home->prepare();
            $home->writeModuleConfiguration($modules);
            $home->writeEnvironmentFiles(
                default: <<<'ENV'
            APP_NAME=NomadeHome
            APP_ENV=development
            APP_DEBUG=true
            APP_LOCALE=fr-CA
            ENV,
            );

            $office->prepare();
            $office->writeModuleConfiguration($modules);
            $office->writeEnvironmentFiles(
                default: <<<'ENV'
            APP_NAME=NomadeOffice
            APP_ENV=production
            APP_DEBUG=false
            APP_LOCALE=en-GB
            ENV,
            );

            $runner = new SkeletonProcessRunner($home);

            $result = $runner->run(
                script: dirname(__DIR__)
                . '/Fixtures/Environment/ApplicationBootstrapRunner.php',
                arguments: [
                    $home->directory,
                    $office->directory,
                ],
                environment: [],
            );

            $this->assertSame(
                0,
                $result['exitCode'],
                $result['stderr'],
            );

            $this->assertSame('', $result['stderr']);

            $this->assertJsonStringEqualsJsonString(
                <<<'JSON'
            {
                "independent": true,
                "home": {
                    "name": "NomadeHome",
                    "environment": "development",
                    "debug": true,
                    "locale": "fr_CA"
                },
                "office": {
                    "name": "NomadeOffice",
                    "environment": "production",
                    "debug": false,
                    "locale": "en_GB"
                }
            }
            JSON,
                $result['stdout'],
                'Application runtimes must preserve independent configurations.'
            );
        } finally {
            $home->remove();
            $office->remove();
        }
    }

    /**
     * Verifies that invalid application settings prevent
     * runtime construction regardless of their source.
     *
     * @param string|null $default Default environment file contents.
     * @param string|null $local Local environment file contents.
     * @param array<string, string> $environment System environment.
     */
    #[DataProvider('invalidEnvironmentProvider')]
    public function testRejectsInvalidApplicationEnvironment(
        ?string $default,
        ?string $local,
        array $environment,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepare();
            $workspace->writeModuleConfiguration([]);
            $workspace->writeEnvironmentFiles($default, $local);

            $runner = new SkeletonProcessRunner($workspace);

            $result = $runner->run(
                script: dirname(__DIR__)
                . '/Fixtures/Environment/ApplicationBootstrapRunner.php',
                arguments: [$workspace->directory],
                environment: $environment,
            );

            $this->assertSame(
                2,
                $result['exitCode'],
                $result['stderr'],
            );

            $this->assertSame('', $result['stdout']);

            $this->assertSame(
                InvalidConfigurationException::invalidTimezone()->getMessage(),
                $result['stderr'],
            );
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Verifies that application configuration injected into a module
     * respects environment source precedence during application boot.
     *
     * @param string|null $default Default environment file contents.
     * @param string|null $local Local environment file contents.
     * @param array<string, string> $environment System environment.
     * @param string $expectedName Expected application name.
     */
    #[DataProvider('environmentSourcePrecedence')]
    public function testInjectsConfigurationUsingEnvironmentSourcePrecedence(
        ?string $default,
        ?string $local,
        array $environment,
        string $expectedName,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepare();
            $workspace->writeEnvironmentFiles($default, $local);

            $workspace->writeModuleConfiguration([
                'example.environment' => [
                    'class' => EnvironmentProbeModule::class,
                    'origin' => ModuleOrigin::Community,
                    'enabled' => true,
                ],
            ]);

            $runner = new SkeletonProcessRunner($workspace);

            $result = $runner->run(
                script: dirname(__DIR__)
                . '/Fixtures/Environment/ApplicationBootstrapRunner.php',
                arguments: [$workspace->directory],
                environment: $environment,
            );

            $this->assertSame(
                0,
                $result['exitCode'],
                $result['stderr'],
            );

            $this->assertSame('', $result['stderr']);

            $this->assertSame(
                $expectedName,
                $result['stdout'],
                'The module must receive the resolved application name.'
            );
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Provides invalid timezone settings from each supported
     * application environment source.
     *
     * @return iterable<string, array{
     *     string|null,
     *     string|null,
     *     array<string, string>
     * }>
     */
    public static function invalidEnvironmentProvider(): iterable
    {
        yield 'invalid default environment file' => [
            'APP_TIMEZONE=Invalid/Zone',
            null,
            [],
        ];

        yield 'invalid local environment file' => [
            null,
            'APP_TIMEZONE=Invalid/Zone',
            [],
        ];

        yield 'invalid system environment' => [
            null,
            null,
            ['APP_TIMEZONE' => 'Invalid/Zone'],
        ];
    }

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
