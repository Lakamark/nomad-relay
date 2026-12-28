<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton;

use NomadRelay\Configuration\EnvironmentKeys;
use App\EnvironmentConfiguration;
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
