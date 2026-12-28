<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentKeysLoader;
use NomadRelay\Exception\Configuration\EnvironmentKeysLoadException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies loading application-specific environment key
 * declarations from PHP configuration files.
 *
 * The loader must preserve required and optional declarations
 * without resolving environment variable values.
 */
final class EnvironmentKeysLoaderTest extends TestCase
{
    /**
     * Directory containing PHP environment key configuration fixtures.
     */
    private const string FIXTURES_DIRECTORY =
        __DIR__ . '/../../../Fixtures/Configuration/EnvironmentKeys/';

    /**
     * Ensure relative configuration paths resolve to the file
     * verified in the current working directory, even when the
     * PHP include path contains a file with the same name.
     */
    public function testRelativeConfigurationPathIgnoresIncludePath(): void
    {
        $applicationDirectory = realpath(
            self::FIXTURES_DIRECTORY . 'Paths/Application'
        );

        $includeDirectory = realpath(
            self::FIXTURES_DIRECTORY . 'Paths/IncludePath'
        );

        $this->assertNotFalse($applicationDirectory);
        $this->assertNotFalse($includeDirectory);

        $this->assertFileExists(
            $applicationDirectory . '/environment.php'
        );

        $this->assertFileExists(
            $includeDirectory . '/environment.php'
        );

        $originalDirectory = getcwd();
        $originalIncludePath = get_include_path();

        $this->assertNotFalse($originalDirectory);

        try {
            $this->assertTrue(chdir($applicationDirectory));

            $this->assertNotFalse(
                set_include_path($includeDirectory)
            );

            $loader = new EnvironmentKeysLoader();

            $keys = $loader->load('environment.php');

            $this->assertSame(
                ['EXPECTED_KEY'],
                $keys->required(),
                'The loader must execute the verified configuration file.'
            );
        } finally {
            set_include_path($originalIncludePath);
            chdir($originalDirectory);
        }
    }

    /**
     * Ensure valid PHP configuration files return the expected
     * application-specific environment key declarations.
     *
     * @param list<string> $expectedRequired
     * @param list<string> $expectedOptional
     */
    #[DataProvider('validConfigurationFiles')]
    public function testLoadsEnvironmentKeysFromConfigurationFile(
        string $filename,
        array $expectedRequired,
        array $expectedOptional,
    ): void {
        $configurationFile = self::FIXTURES_DIRECTORY . $filename;

        $this->assertFileExists($configurationFile);

        $loader = new EnvironmentKeysLoader();

        $keys = $loader->load($configurationFile);

        $this->assertInstanceOf(EnvironmentKeys::class, $keys);
        $this->assertSame($expectedRequired, $keys->required());
        $this->assertSame($expectedOptional, $keys->optional());
    }

    /**
     * Ensure configuration files returning incompatible values
     * are rejected with an explicit loading exception.
     */
    #[DataProvider('invalidConfigurationFiles')]
    public function testRejectsInvalidConfigurationReturnType(
        string $filename,
    ): void {
        $configurationFile = self::FIXTURES_DIRECTORY . 'Invalid/' . $filename;

        $this->assertFileExists($configurationFile);

        $loader = new EnvironmentKeysLoader();

        $this->expectException(EnvironmentKeysLoadException::class);
        $this->expectExceptionMessageIs(
            'Environment configuration must return an EnvironmentKeys instance.'
        );

        $loader->load($configurationFile);
    }

    /**
     * Ensure paths that do not reference an existing regular
     * file are rejected with an explicit loading exception.
     */
    #[DataProvider('invalidConfigurationPaths')]
    public function testRejectsInvalidConfigurationPath(
        string $relativePath,
    ): void {
        $configurationFile = self::FIXTURES_DIRECTORY . $relativePath;

        $loader = new EnvironmentKeysLoader();

        $this->expectException(EnvironmentKeysLoadException::class);
        $this->expectExceptionMessageIs(
            'Environment configuration must reference an existing regular file.'
        );

        $loader->load($configurationFile);
    }

    /**
     * Ensure PHP configuration files cannot implicitly access
     * internal variables belonging to the environment keys loader.
     */
    #[DataProvider('internalLoaderVariables')]
    public function testIsolatesConfigurationFromLoaderScope(
        string $visibilityMarker,
    ): void {
        $configurationFile = self::FIXTURES_DIRECTORY . 'scope.php';

        $this->assertFileExists($configurationFile);

        $loader = new EnvironmentKeysLoader();

        $keys = $loader->load($configurationFile);

        $this->assertNotContains(
            $visibilityMarker,
            $keys->optional(),
            'Configuration files must not inherit internal loader variables.'
        );
    }

    /**
     * Provides markers identifying inherited execution context
     * that must remain inaccessible to configuration files.
     *
     * @return iterable<string, array{string}>
     */
    public static function internalLoaderVariables(): iterable
    {
        yield 'loader instance is not accessible' => [
            'LOADER_INSTANCE_VISIBLE',
        ];

        yield 'no local variables are inherited' => [
            'LOADER_VARIABLES_VISIBLE',
        ];
    }

    /**
     * Provides paths that do not reference existing regular files.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidConfigurationPaths(): iterable
    {
        yield 'non-existent configuration file' => [
            'does-not-exist.php',
        ];

        yield 'directory instead of a configuration file' => [
            'Invalid',
        ];
    }

    /**
     * Provides PHP configuration files returning values that
     * do not satisfy the environment keys contract.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidConfigurationFiles(): iterable
    {
        yield 'array instead of EnvironmentKeys' => [
            'array.php',
        ];

        yield 'boolean instead of EnvironmentKeys' => [
            'boolean.php',
        ];

        yield 'integer instead of EnvironmentKeys' => [
            'integer.php',
        ];

        yield 'string instead of EnvironmentKeys' => [
            'string.php',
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
     * Provides valid PHP environment key configuration files
     * and their expected application-specific declarations.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function validConfigurationFiles(): iterable
    {
        yield 'no application-specific keys' => [
            'empty.php',
            [],
            [],
        ];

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
}
