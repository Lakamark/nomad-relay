<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\EnvironmentKeysLoader;
use NomadRelay\Configuration\EnvironmentLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the environment template distributed with
 * the standalone Skeleton application.
 */
final class EnvironmentExampleTest extends TestCase
{
    private const string ENVIRONMENT_EXAMPLE =
        __DIR__ . '/../../../packages/skeleton/.env.example';

    /**
     * Ensure the distributed environment template can be used
     * as a local environment file without changing the default
     * application configuration provided by Core.
     */
    public function testEnvironmentExamplePreservesCoreDefaults(): void
    {
        $directory = sys_get_temp_dir()
            . '/nomadrelay-skeleton-environment-'
            . bin2hex(random_bytes(8));

        $configurationFile = dirname(__DIR__, 3)
            . '/packages/skeleton/config/environment.php';

        $localEnvironment = $directory . '/.env.local';

        $this->assertFileExists(self::ENVIRONMENT_EXAMPLE);
        $this->assertFileExists($configurationFile);
        $this->assertTrue(mkdir($directory, 0700));

        try {
            $this->assertTrue(
                copy(self::ENVIRONMENT_EXAMPLE, $localEnvironment)
            );

            $keys = new EnvironmentKeysLoader()->load($configurationFile);

            $values = new EnvironmentLoader($keys)->load(
                projectDirectory: $directory,
                systemEnvironment: [],
            );

            $expected = ApplicationConfig::fromEnvironment([]);
            $actual = ApplicationConfig::fromEnvironment($values);

            $this->assertCount(5, $values);
            $this->assertSame($expected->name, $actual->name);
            $this->assertSame($expected->environment, $actual->environment);
            $this->assertSame($expected->debug, $actual->debug);
            $this->assertSame(
                $expected->timezone->getName(),
                $actual->timezone->getName()
            );
            $this->assertSame($expected->locale, $actual->locale);
        } finally {
            if (is_file($localEnvironment)) {
                unlink($localEnvironment);
            }

            rmdir($directory);
        }
    }

    /**
     * Ensure the distributed environment template declares
     * each built-in application environment variable.
     */
    #[DataProvider('builtInEnvironmentVariables')]
    public function testDeclaresBuiltInEnvironmentVariable(
        string $name,
    ): void {
        $this->assertFileExists(self::ENVIRONMENT_EXAMPLE);

        $contents = file_get_contents(self::ENVIRONMENT_EXAMPLE);

        $this->assertNotFalse($contents);

        $this->assertMatchesRegularExpression(
            '/^' . preg_quote($name, '/') . '=/m',
            $contents,
            "The environment template must declare {$name}."
        );
    }

    /**
     * Provides the built-in environment variables expected
     * in the distributed Skeleton template.
     *
     * @return iterable<string, array{string}>
     */
    public static function builtInEnvironmentVariables(): iterable
    {
        yield 'application name' => [
            'APP_NAME',
        ];

        yield 'application environment' => [
            'APP_ENV',
        ];

        yield 'application debug mode' => [
            'APP_DEBUG',
        ];

        yield 'application timezone' => [
            'APP_TIMEZONE',
        ];

        yield 'application locale' => [
            'APP_LOCALE',
        ];
    }
}
