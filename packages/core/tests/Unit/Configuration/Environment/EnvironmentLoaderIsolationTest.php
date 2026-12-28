<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verifies isolation between successive environment loading
 * operations and independent environment loader instances.
 *
 * Previously resolved configuration values must never influence
 * subsequent loading operations.
 */
final class EnvironmentLoaderIsolationTest extends EnvironmentLoaderTestCase
{
    /**
     * Ensure successive loading operations read the latest
     * contents of an environment file.
     */
    #[DataProvider('modifiedEnvironmentFiles')]
    public function testReloadsModifiedEnvironmentFile(
        string $filename,
        string $name,
        string $initialValue,
        string $updatedValue,
    ): void {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            $filename,
            $name . '=' . $initialValue
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->writeEnvironmentFile(
            $filename,
            $name . '=' . $updatedValue
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame([$name => $initialValue], $first);
        $this->assertSame([$name => $updatedValue], $second);
    }

    /**
     * Ensure removing an environment file prevents its previous
     * values from appearing in subsequent loading operations.
     */
    #[DataProvider('environmentFilenames')]
    public function testDoesNotRetainDeletedEnvironmentFile(
        string $filename,
    ): void {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=NomadeHome'
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(
            ['APP_NAME' => 'NomadeHome'],
            $first
        );

        $this->assertTrue(
            unlink($this->directory . DIRECTORY_SEPARATOR . $filename)
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame([], $second);
    }

    /**
     * Ensure replacing an environment file with an empty file
     * removes previously resolved variables.
     */
    #[DataProvider('environmentFilenames')]
    public function testDoesNotRetainValuesFromEmptiedEnvironmentFile(
        string $filename,
    ): void {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=NomadeHome'
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->writeEnvironmentFile($filename, '');

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(['APP_NAME' => 'NomadeHome'], $first);
        $this->assertSame([], $second);
    }

    /**
     * Ensure variables removed from a file are not retained
     * when other variables remain present.
     */
    #[DataProvider('environmentFilenames')]
    public function testDoesNotRetainRemovedEnvironmentVariables(
        string $filename,
    ): void {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            $filename,
            "APP_NAME=NomadeHome\nAPP_ENV=local"
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->writeEnvironmentFile(
            $filename,
            'APP_ENV=testing'
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertArrayHasKey('APP_NAME', $first);
        $this->assertArrayNotHasKey('APP_NAME', $second);
        $this->assertSame(['APP_ENV' => 'testing'], $second);
    }

    /**
     * Ensure adding a local environment file after an initial
     * load immediately applies its higher-priority values.
     */
    public function testDetectsNewLocalEnvironmentFile(): void
    {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME=NomadRelay'
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'APP_NAME=NomadeHome'
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame('NomadRelay', $first['APP_NAME']);
        $this->assertSame('NomadeHome', $second['APP_NAME']);
    }

    /**
     * Ensure deleting a local environment file restores
     * values from the default environment file.
     */
    public function testRestoresDefaultValuesAfterLocalFileDeletion(): void
    {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME=NomadRelay'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'APP_NAME=NomadeHome'
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame('NomadeHome', $first['APP_NAME']);

        $this->assertTrue(
            unlink($this->directory . DIRECTORY_SEPARATOR . '.env.local')
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame('NomadRelay', $second['APP_NAME']);
    }

    /**
     * Ensure explicitly supplied environment arrays remain
     * independent between successive loading operations.
     *
     * @param array<string, string> $initial
     * @param array<string, string> $updated
     */
    #[DataProvider('successiveExplicitEnvironments')]
    public function testIsolatesSuccessiveExplicitEnvironments(
        array $initial,
        array $updated,
    ): void {
        $loader = new EnvironmentLoader();

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $initial,
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $updated,
        );

        $this->assertSame($initial, $first);
        $this->assertSame($updated, $second);
    }

    /**
     * Ensure removing an explicit system override restores
     * the current environment file value.
     */
    public function testDoesNotRetainExplicitSystemOverride(): void
    {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            '.env',
            'APP_ENV=production'
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_ENV' => 'testing',
            ],
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame('testing', $first['APP_ENV']);
        $this->assertSame('production', $second['APP_ENV']);
    }

    /**
     * Ensure modifications made to a returned environment
     * array cannot affect subsequent loading operations.
     */
    public function testReturnedEnvironmentCanBeModifiedIndependently(): void
    {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            '.env',
            "APP_NAME=NomadRelay\nAPP_ENV=production"
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $first['APP_NAME'] = 'Modified';
        $first['UNKNOWN_VARIABLE'] = 'Injected';

        unset($first['APP_ENV']);

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(
            [
                'APP_NAME' => 'NomadRelay',
                'APP_ENV' => 'production',
            ],
            $second
        );

        $this->assertArrayNotHasKey('UNKNOWN_VARIABLE', $second);
    }

    /**
     * Ensure independent loaders retain their own environment
     * key registrations without sharing application state.
     */
    public function testIsolatesEnvironmentKeyRegistrationsBetweenInstances(): void
    {
        $firstLoader = new EnvironmentLoader(
            new EnvironmentKeys(
                optional: ['WEATHER_API_KEY'],
            )
        );

        $secondLoader = new EnvironmentLoader(
            new EnvironmentKeys(
                optional: ['OPENAI_API_KEY'],
            )
        );

        $systemEnvironment = [
            'WEATHER_API_KEY' => 'synthetic-weather-key',
            'OPENAI_API_KEY' => 'synthetic-openai-key',
        ];

        $first = $firstLoader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $second = $secondLoader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $this->assertSame(
            ['WEATHER_API_KEY' => 'synthetic-weather-key'],
            $first
        );

        $this->assertSame(
            ['OPENAI_API_KEY' => 'synthetic-openai-key'],
            $second
        );
    }

    /**
     * Ensure a previously supplied sensitive value is not
     * retained when a later load omits the variable.
     */
    public function testDoesNotRetainSensitiveValuesBetweenLoads(): void
    {
        $loader = new EnvironmentLoader(
            new EnvironmentKeys(
                optional: ['API_SECRET'],
            )
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'API_SECRET' => 'synthetic-secret',
            ],
        );

        $second = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertArrayHasKey('API_SECRET', $first);
        $this->assertArrayNotHasKey('API_SECRET', $second);
        $this->assertSame([], $second);
    }

    /**
     * Ensure a loader remains reusable after encountering
     * a malformed environment file.
     */
    #[DataProvider('environmentFilenames')]
    public function testRecoversAfterMalformedEnvironmentFile(
        string $filename,
    ): void {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME="Unclosed value'
        );

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('Malformed environment syntax must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertSame(
                sprintf(
                    'Invalid syntax in environment file "%s".',
                    $filename
                ),
                $exception->getMessage()
            );
        }

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=NomadeHome'
        );

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(
            ['APP_NAME' => 'NomadeHome'],
            $environment
        );
    }

    /**
     * Ensure a loader remains reusable after rejecting
     * an unknown environment variable.
     */
    #[DataProvider('environmentFilenames')]
    public function testRecoversAfterUnknownEnvironmentVariable(
        string $filename,
    ): void {
        $loader = new EnvironmentLoader();

        $this->writeEnvironmentFile(
            $filename,
            'UNKNOWN_VARIABLE=value'
        );

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('Unknown environment variables must be rejected.');
        } catch (InvalidEnvironmentKeyException $exception) {
            $this->assertSame(
                sprintf(
                    'Unknown environment variable "UNKNOWN_VARIABLE" in "%s".',
                    $filename
                ),
                $exception->getMessage()
            );
        }

        $this->writeEnvironmentFile(
            $filename,
            'APP_ENV=local'
        );

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(
            ['APP_ENV' => 'local'],
            $environment
        );
    }

    /**
     * Ensure a loader remains reusable after a required
     * environment variable validation failure.
     */
    public function testRecoversAfterMissingRequiredVariable(): void
    {
        $loader = new EnvironmentLoader(
            new EnvironmentKeys(
                required: ['WEATHER_API_KEY'],
            )
        );

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('Missing required variables must be rejected.');
        } catch (InvalidConfigurationException $exception) {
            $this->assertSame(
                'Required environment variable "WEATHER_API_KEY" is missing.',
                $exception->getMessage()
            );
        }

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => 'synthetic-key',
            ],
        );

        $this->assertSame(
            ['WEATHER_API_KEY' => 'synthetic-key'],
            $environment
        );
    }

    /**
     * Ensure previously valid required values cannot satisfy
     * a subsequent loading operation.
     */
    public function testRevalidatesRequiredVariablesOnEveryLoad(): void
    {
        $loader = new EnvironmentLoader(
            new EnvironmentKeys(
                required: ['WEATHER_API_KEY'],
            )
        );

        $first = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => 'synthetic-key',
            ],
        );

        $this->assertSame(
            ['WEATHER_API_KEY' => 'synthetic-key'],
            $first
        );

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable "WEATHER_API_KEY" is missing.'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Provide environment files whose contents change
     * between successive loading operations.
     *
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function modifiedEnvironmentFiles(): iterable
    {
        $cases = [
            'application name' => [
                'APP_NAME',
                'NomadRelay',
                'NomadeHome',
            ],

            'application environment' => [
                'APP_ENV',
                'production',
                'local',
            ],

            'debug enabled' => [
                'APP_DEBUG',
                'false',
                'true',
            ],

            'debug disabled' => [
                'APP_DEBUG',
                'true',
                'false',
            ],

            'numeric debug flag' => [
                'APP_DEBUG',
                '1',
                '0',
            ],

            'timezone' => [
                'APP_TIMEZONE',
                'UTC',
                'America/Toronto',
            ],

            'locale' => [
                'APP_LOCALE',
                'en',
                'fr_CA',
            ],

            'empty value' => [
                'APP_NAME',
                'NomadeHome',
                '',
            ],

            'previously empty value' => [
                'APP_NAME',
                '',
                'NomadeHome',
            ],
        ];

        foreach (['.env', '.env.local'] as $filename) {
            foreach ($cases as $description => [$name, $initial, $updated]) {
                yield $filename . ' - ' . $description => [
                    $filename,
                    $name,
                    $initial,
                    $updated,
                ];
            }
        }
    }

    /**
     * Provide successive explicit environment arrays that
     * must remain independent from each other.
     *
     * @return iterable<string, array{
     *     array<string, string>,
     *     array<string, string>
     * }>
     */
    public static function successiveExplicitEnvironments(): iterable
    {
        yield 'different application names' => [
            ['APP_NAME' => 'NomadRelay'],
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'different environments' => [
            ['APP_ENV' => 'production'],
            ['APP_ENV' => 'testing'],
        ];

        yield 'debug enabled then disabled' => [
            ['APP_DEBUG' => 'true'],
            ['APP_DEBUG' => 'false'],
        ];

        yield 'numeric debug disabled' => [
            ['APP_DEBUG' => '1'],
            ['APP_DEBUG' => '0'],
        ];

        yield 'remove all variables' => [
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
            ],
            [],
        ];

        yield 'add variables after empty environment' => [
            [],
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
            ],
        ];

        yield 'replace unrelated variables' => [
            ['APP_NAME' => 'NomadeHome'],
            ['APP_LOCALE' => 'fr_CA'],
        ];

        yield 'replace valid value with empty string' => [
            ['APP_NAME' => 'NomadeHome'],
            ['APP_NAME' => ''],
        ];

        yield 'replace empty string with valid value' => [
            ['APP_NAME' => ''],
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'remove one of multiple variables' => [
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
            ],
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'production',
            ],
        ];
    }

    /**
     * Provide supported runtime environment filenames.
     *
     * @return iterable<string, array{string}>
     */
    public static function environmentFilenames(): iterable
    {
        yield 'default environment file' => ['.env'];

        yield 'local environment file' => ['.env.local'];
    }
}
