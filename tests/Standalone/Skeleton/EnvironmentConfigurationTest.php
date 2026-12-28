<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentKeysLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the default environment key declarations
 * distributed with the standalone Skeleton application.
 */
final class EnvironmentConfigurationTest extends TestCase
{
    /**
     * Ensure the Skeleton does not impose application-specific
     * environment keys on newly created projects.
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

        $loader = new EnvironmentKeysLoader();

        $keys = $loader->load($configurationFile);

        $this->assertInstanceOf(EnvironmentKeys::class, $keys);

        $actualKeys = match ($category) {
            'required' => $keys->required(),
            'optional' => $keys->optional(),
        };

        $this->assertSame($expectedKeys, $actualKeys);
    }

    /**
     * Provides the expected default environment key declarations.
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
