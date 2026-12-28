<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Configuration;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\Environment;
use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentKeysLoader;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Tests\Unit\Configuration\Environment\EnvironmentLoaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Exercise the file loader and typed configuration together without process state.
 */
final class EnvironmentLoaderIntegrationTest extends EnvironmentLoaderTestCase
{
    /**
     * Keep application-specific values available to their owning services.
     */
    public function testPreservesRegisteredApplicationValues(): void
    {
        $this->writeEnvironmentFile('.env.local', "APP_NAME=NomadeHome\nWEATHER_API_KEY=demo");
        $keys = new EnvironmentKeys(required: ['WEATHER_API_KEY'], optional: ['WEATHER_CITY']);
        $values = new EnvironmentLoader($keys)->load($this->directory, ['WEATHER_CITY' => 'Québec']);

        $config = ApplicationConfig::fromEnvironment($values);

        $this->assertSame('NomadeHome', $config->name);
        $this->assertSame('demo', $values['WEATHER_API_KEY']);
        $this->assertSame('Québec', $values['WEATHER_CITY']);
    }

    /**
     * Verify that PHP environment key declarations integrate with
     * environment file loading, system variable precedence and
     * typed application configuration.
     */
    public function testLoadsApplicationEnvironmentFromPhpKeyDeclarations(): void
    {
        $configurationFile = dirname(__DIR__, 2)
            . '/Fixtures/Configuration/EnvironmentKeys/mixed.php';

        $this->assertFileExists($configurationFile);

        $this->writeEnvironmentFile(
            '.env',
            <<<'ENV'
        APP_NAME=NomadRelay
        APP_ENV=development
        APP_DEBUG=false
        WEATHER_API_KEY=demo-default
        WEATHER_API_URL=https://weather.example.com
        ENV
        );

        $this->writeEnvironmentFile(
            '.env.local',
            <<<'ENV'
        APP_NAME=NomadeHome
        APP_DEBUG=true
        WEATHER_API_KEY=demo-local
        OPENAI_MODEL=demo-model
        ENV
        );

        $keys = new EnvironmentKeysLoader()->load($configurationFile);

        $values = new EnvironmentLoader($keys)->load(
            $this->directory,
            [
                'APP_ENV' => 'testing',
                'WEATHER_API_KEY' => 'demo-system',
            ]
        );

        $config = ApplicationConfig::fromEnvironment($values);

        $this->assertSame('NomadeHome', $config->name);
        $this->assertSame('testing', $config->environment->value);
        $this->assertTrue($config->debug);

        $this->assertSame('demo-system', $values['WEATHER_API_KEY']);

        $this->assertSame(
            'https://weather.example.com',
            $values['WEATHER_API_URL']
        );

        $this->assertSame('demo-model', $values['OPENAI_MODEL']);
        $this->assertArrayNotHasKey('OPENAI_API_KEY', $values);
    }

    /**
     * Resolve each source before normalizing the five application settings.
     *
     * @param array<string, string> $system
     * @param array{string, Environment, bool, string, string} $expected
     */
    #[DataProvider('configurations')]
    public function testCreatesTypedConfiguration(
        ?string $defaults,
        ?string $local,
        array $system,
        array $expected,
    ): void {
        if ($defaults !== null) {
            $this->writeEnvironmentFile('.env', $defaults);
        }

        if ($local !== null) {
            $this->writeEnvironmentFile('.env.local', $local);
        }

        $values = new EnvironmentLoader()->load($this->directory, $system);
        $config = ApplicationConfig::fromEnvironment($values);

        $this->assertSame($expected[0], $config->name);
        $this->assertSame($expected[1], $config->environment);
        $this->assertSame($expected[2], $config->debug);
        $this->assertSame($expected[3], $config->timezone->getName());
        $this->assertSame($expected[4], $config->locale);
    }

    /**
     * Verify the typed configuration rejects invalid settings after resolution.
     *
     * @param array<string, string> $system
     */
    #[DataProvider('invalidConfigurations')]
    public function testRejectsInvalidFinalSettings(string $file, array $system, string $message): void
    {
        $this->writeEnvironmentFile('.env.local', $file);
        $values = new EnvironmentLoader()->load($this->directory, $system);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIs($message);

        ApplicationConfig::fromEnvironment($values);
    }

    /**
     * Provide invalid final settings and exact public exception messages.
     *
     * @return iterable<string, array{string, array<string, string>, string}>
     */
    public static function invalidConfigurations(): iterable
    {
        $debug = 'APP_DEBUG cannot be enabled when APP_ENV is production. '
            . 'Set APP_DEBUG=false to disable debug mode.';

        yield 'production by default' => ['APP_DEBUG=true', [], $debug];
        yield 'system switches to production' => [
            "APP_ENV=local\nAPP_DEBUG=on",
            ['APP_ENV' => 'production'],
            $debug,
        ];
        yield 'invalid timezone' => [
            'APP_TIMEZONE=Invalid/Zone',
            [],
            'APP_TIMEZONE must be a supported timezone identifier. '
            . 'Use a timezone such as America/Toronto, Europe/Paris or UTC.',
        ];
        yield 'invalid locale override' => [
            'APP_LOCALE=en',
            ['APP_LOCALE' => 'fr-Canada'],
            'APP_LOCALE must contain a two-letter language code '
            . 'optionally followed by a two-letter region code. '
            . 'Use a locale such as en, fr, fr_CA or en-US.',
        ];
    }


    /**
     * Cover standalone sources, inherited defaults and competing overrides.
     *
     * @return iterable<string, array{?string, ?string, array<string, string>,
     *     array{string, Environment, bool, string, string}}>
     */
    public static function configurations(): iterable
    {
        $defaults = ['NomadRelay', Environment::Production, false, 'America/Toronto', 'en'];

        yield 'no files' => [null, null, [], $defaults];
        yield 'empty files' => ['', '', [], $defaults];
        yield 'default file alone' => [
            "APP_NAME=Dashboard\nAPP_ENV=testing\nAPP_DEBUG=yes\nAPP_TIMEZONE=UTC\nAPP_LOCALE=EN-us",
            null,
            [],
            ['Dashboard', Environment::Testing, true, 'UTC', 'en_US'],
        ];
        yield 'personal file alone' => [
            null,
            "APP_NAME=NomadeHome\nAPP_LOCALE=fr-CA",
            [],
            ['NomadeHome', Environment::Production, false, 'America/Toronto', 'fr_CA'],
        ];
        yield 'explicit system alone' => [
            null,
            null,
            ['APP_NAME' => '  Québec  ', 'APP_ENV' => ' LOCAL ', 'APP_DEBUG' => 'ON'],
            ['Québec', Environment::Local, true, 'America/Toronto', 'en'],
        ];
        yield 'local overrides default' => [
            "APP_NAME=Base\nAPP_DEBUG=1\nAPP_ENV=development",
            "APP_NAME=Local\nAPP_DEBUG=0",
            [],
            ['Local', Environment::Development, false, 'America/Toronto', 'en'],
        ];
        yield 'system wins while other sources contribute' => [
            "APP_NAME=Base\nAPP_TIMEZONE=Europe/Paris\nAPP_DEBUG=true",
            "APP_NAME=Local\nAPP_ENV=staging\nAPP_LOCALE=FR_ca",
            ['APP_NAME' => 'Server', 'APP_DEBUG' => 'off'],
            ['Server', Environment::Staging, false, 'Europe/Paris', 'fr_CA'],
        ];
        yield 'validate only the final timezone' => [
            'APP_TIMEZONE=Invalid/Zone',
            null,
            ['APP_TIMEZONE' => 'UTC'],
            ['NomadRelay', Environment::Production, false, 'UTC', 'en'],
        ];
        yield 'interpolation precedes normalization' => [
            null,
            "APP_LOCALE=fr-ca\n" . 'APP_NAME=Home-${APP_LOCALE}',
            [],
            ['Home-fr-ca', Environment::Production, false, 'America/Toronto', 'fr_CA'],
        ];
    }
}
