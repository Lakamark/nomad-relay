<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton;

use NomadRelay\Configuration\EnvironmentKeys;
use App\EnvironmentConfiguration;
use App\Exception\InvalidEnvironmentConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the environment configuration distributed with
 * the standalone Skeleton application.
 */
final class EnvironmentConfigurationTest extends TestCase
{
    /**
     * Ensures that the default environment configuration
     * does not declare application-specific keys.
     *
     * @param 'required'|'optional' $category
     * @param list<string> $expectedKeys
     */
    #[DataProvider('defaultEnvironmentKeysProvider')]
    public function testDefaultEnvironmentConfigurationDeclaresNoCustomKeys(
        string $category,
        array $expectedKeys,
    ): void {
        $configurationFile = dirname(__DIR__, 3)
            . '/packages/skeleton/config/environment.php';

        $this->assertFileExists($configurationFile);

        $configuration = new EnvironmentConfiguration();

        $keys = $configuration->load($configurationFile);

        $this->assertInstanceOf(EnvironmentKeys::class, $keys);

        $actualKeys = match ($category) {
            'required' => $keys->required(),
            'optional' => $keys->optional(),
        };

        $this->assertSame($expectedKeys, $actualKeys);
    }

    /**
     * Ensures that application-specific environment keys are
     * loaded from the supplied configuration file.
     *
     * @param list<string> $expectedRequired
     * @param list<string> $expectedOptional
     */
    #[DataProvider('customEnvironmentKeysProvider')]
    public function testLoadsCustomEnvironmentKeysFromConfigurationFile(
        string $filename,
        array $expectedRequired,
        array $expectedOptional,
    ): void {
        $configurationFile = __DIR__ . '/Fixtures/Environment/' . $filename;

        $this->assertFileExists($configurationFile);

        $configuration = new EnvironmentConfiguration();

        $keys = $configuration->load($configurationFile);

        $this->assertInstanceOf(EnvironmentKeys::class, $keys);
        $this->assertSame($expectedRequired, $keys->required());
        $this->assertSame($expectedOptional, $keys->optional());
    }

    /**
     * Ensures that configuration files returning an incompatible
     * value are rejected with an explicit exception.
     */
    #[DataProvider('invalidEnvironmentConfigurationProvider')]
    public function testRejectsInvalidEnvironmentConfiguration(
        string $filename,
    ): void {
        $configurationFile = __DIR__
            . '/Fixtures/Environment/Invalid/'
            . $filename;

        $this->assertFileExists($configurationFile);

        $configuration = new EnvironmentConfiguration();

        $this->expectException(InvalidEnvironmentConfigurationException::class);
        $this->expectExceptionMessageIs(
            'Environment configuration must return an EnvironmentKeys instance.'
        );

        $configuration->load($configurationFile);
    }

    /**
     * Provides configuration files returning unsupported values.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidEnvironmentConfigurationProvider(): iterable
    {
        yield 'array instead of EnvironmentKeys' => [
            'array.php',
        ];

        yield 'string instead of EnvironmentKeys' => [
            'string.php',
        ];

        yield 'integer instead of EnvironmentKeys' => [
            'integer.php',
        ];

        yield 'boolean instead of EnvironmentKeys' => [
            'boolean.php',
        ];

        yield 'null instead of EnvironmentKeys' => [
            'null.php',
        ];

        yield 'incompatible object' => [
            'object.php',
        ];

        yield 'missing return statement' => [
            'missing-return.php',
        ];
    }

    /**
     * Provides valid application-specific environment configurations.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function customEnvironmentKeysProvider(): iterable
    {
        yield 'required keys only' => [
            'required.php',
            ['WEATHER_API_KEY'],
            [],
        ];

        yield 'optional keys only' => [
            'optional.php',
            [],
            ['OPENAI_API_KEY'],
        ];

        yield 'required and optional keys' => [
            'mixed.php',
            ['WEATHER_API_KEY', 'WEATHER_API_URL'],
            ['OPENAI_API_KEY', 'OPENAI_MODEL'],
        ];
    }

    /**
     * Provides the expected application-specific environment
     * keys for each supported configuration category.
     *
     * @return iterable<string, array{'required'|'optional', list<string>}>
     */
    public static function defaultEnvironmentKeysProvider(): iterable
    {
        yield 'no required custom keys by default' => [
            'required',
            [],
        ];

        yield 'no optional custom keys by default' => [
            'optional',
            [],
        ];
    }
}
