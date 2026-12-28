<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verifies that environment files contain only recognized
 * built-in or explicitly registered application variables.
 *
 * Unknown variables must be rejected before environment
 * sources are merged to prevent configuration mistakes
 * from being silently ignored.
 */
final class EnvironmentLoaderUnknownKeyTest extends EnvironmentLoaderTestCase
{
    /**
     * Ensure unknown variables are rejected regardless
     * of the environment file containing them.
     */
    #[DataProvider('unknownEnvironmentVariables')]
    public function testRejectsUnknownEnvironmentVariable(
        string $filename,
        string $contents,
        string $name,
    ): void {
        $this->writeEnvironmentFile($filename, $contents);

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Unknown environment variable "%s" in "%s".',
                $name,
                $filename
            )
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure the first unknown variable is reported according
     * to its declaration order within the environment file.
     */
    #[DataProvider('environmentFilenames')]
    public function testReportsFirstUnknownEnvironmentVariable(
        string $filename,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            <<<'ENV'
            APP_NAME=NomadeHome
            FIRST_UNKNOWN=first
            APP_ENV=local
            SECOND_UNKNOWN=second
            THIRD_UNKNOWN=third
            ENV
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Unknown environment variable "FIRST_UNKNOWN" in "%s".',
                $filename
            )
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure a valid local environment file cannot conceal
     * an unknown variable from the default environment file.
     */
    public function testRejectsUnknownDefaultVariableDespiteValidLocalFile(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'APP_NMAE=NomadeHome'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'APP_NAME=NomadeHome'
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Unknown environment variable "APP_NMAE" in ".env".'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure unknown local variables are rejected even when
     * the default environment configuration is valid.
     */
    public function testRejectsUnknownLocalVariableDespiteValidDefaultFile(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME=NomadRelay'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'APP_NMAE=NomadeHome'
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Unknown environment variable "APP_NMAE" in ".env.local".'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure system environment values cannot conceal unknown
     * variable declarations originating from environment files.
     */
    #[DataProvider('environmentFilenames')]
    public function testRejectsUnknownVariableDespiteSystemOverride(
        string $filename,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            'UNKNOWN_VARIABLE=file-value'
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Unknown environment variable "UNKNOWN_VARIABLE" in "%s".',
                $filename
            )
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'UNKNOWN_VARIABLE' => 'system-value',
            ],
        );
    }

    /**
     * Ensure default environment files are validated before
     * local environment files when both contain unknown keys.
     */
    public function testReportsUnknownDefaultVariableBeforeLocalVariable(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'UNKNOWN_DEFAULT=first'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'UNKNOWN_LOCAL=second'
        );

        $loader = new EnvironmentLoader();

        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Unknown environment variable "UNKNOWN_DEFAULT" in ".env".'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure unknown file variables are reported before
     * checking missing required application variables.
     */
    public function testValidatesUnknownKeysBeforeRequiredValues(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'WATHER_API_KEY=example'
        );

        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Unknown environment variable "WATHER_API_KEY" in ".env".'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );
    }

    /**
     * Ensure explicitly registered application variables
     * are accepted alongside built-in environment variables.
     */
    #[DataProvider('registeredEnvironmentVariables')]
    public function testAcceptsRegisteredEnvironmentVariables(
        string $filename,
        string $name,
        string $value,
        bool $required,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            sprintf('%s=%s', $name, $value)
        );

        $keys = new EnvironmentKeys(
            required: $required ? [$name] : [],
            optional: $required ? [] : [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(
            [$name => $value],
            $environment
        );
    }

    /**
     * Ensure custom variable registrations do not prevent
     * built-in environment variables from being loaded.
     */
    #[DataProvider('environmentFilenames')]
    public function testPreservesBuiltInVariablesWithCustomRegistrations(
        string $filename,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            <<<'ENV'
            APP_NAME=NomadeHome
            APP_ENV=local
            APP_DEBUG=true
            APP_TIMEZONE=America/Toronto
            APP_LOCALE=fr_CA
            WEATHER_API_KEY=synthetic-key
            CLOCK_FORMAT=24
            ENV
        );

        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
            optional: ['CLOCK_FORMAT'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'APP_TIMEZONE' => 'America/Toronto',
                'APP_LOCALE' => 'fr_CA',
                'WEATHER_API_KEY' => 'synthetic-key',
                'CLOCK_FORMAT' => '24',
            ],
            $environment
        );
    }

    /**
     * Ensure comments containing unknown variable names
     * are ignored during environment validation.
     */
    #[DataProvider('environmentFilenames')]
    public function testIgnoresUnknownVariablesInsideComments(
        string $filename,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            <<<'ENV'
            # UNKNOWN_VARIABLE=example
            # WEATHER_API_KEY=example
            APP_NAME=NomadeHome
            # APP_NMAE=Typo
            ENV
        );

        $loader = new EnvironmentLoader();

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
     * Ensure unknown variables declared in the example file
     * never participate in runtime key validation.
     */
    public function testIgnoresUnknownVariablesInsideExampleFile(): void
    {
        $this->writeEnvironmentFile(
            '.env.example',
            'UNKNOWN_VARIABLE=example'
        );

        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME=NomadeHome'
        );

        $loader = new EnvironmentLoader();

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
     * Ensure unknown variable exceptions identify the key
     * without exposing its value or absolute filesystem path.
     */
    #[DataProvider('environmentFilenames')]
    public function testDoesNotExposeUnknownEnvironmentVariableValue(
        string $filename,
    ): void {
        $sensitiveValue = 'synthetic-secret-' . bin2hex(random_bytes(16));

        $this->writeEnvironmentFile(
            $filename,
            'UNREGISTERED_API_KEY=' . $sensitiveValue
        );

        $loader = new EnvironmentLoader();

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('Unknown environment variables must be rejected.');
        } catch (InvalidEnvironmentKeyException $exception) {
            $this->assertStringNotContainsString(
                $sensitiveValue,
                $exception->getMessage()
            );

            $this->assertStringNotContainsString(
                $this->directory,
                $exception->getMessage()
            );

            $this->assertNull($exception->getPrevious());

            $this->assertSame(
                sprintf(
                    'Unknown environment variable "UNREGISTERED_API_KEY" in "%s".',
                    $filename
                ),
                $exception->getMessage()
            );
        }
    }

    /**
     * Provide unknown but syntactically valid dotenv variable
     * declarations for both supported environment files.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function unknownEnvironmentVariables(): iterable
    {
        $cases = [
            'unknown variable' => [
                'UNKNOWN_VARIABLE=value',
                'UNKNOWN_VARIABLE',
            ],

            'misspelled application name' => [
                'APP_NMAE=NomadeHome',
                'APP_NMAE',
            ],

            'misspelled application environment' => [
                'APP_ENVI=local',
                'APP_ENVI',
            ],

            'misspelled application debug' => [
                'APP_DEGUB=true',
                'APP_DEGUB',
            ],

            'misspelled application timezone' => [
                'APP_TIMEZON=UTC',
                'APP_TIMEZON',
            ],

            'misspelled application locale' => [
                'APP_LOCAL=fr_CA',
                'APP_LOCAL',
            ],

            'unregistered weather API key' => [
                'WEATHER_API_KEY=example',
                'WEATHER_API_KEY',
            ],

            'unregistered OpenAI API key' => [
                'OPENAI_API_KEY=example',
                'OPENAI_API_KEY',
            ],

            'unregistered database password' => [
                'DB_PASSWORD=example',
                'DB_PASSWORD',
            ],

            'unregistered application secret' => [
                'APP_SECRET=example',
                'APP_SECRET',
            ],

            'unregistered module setting' => [
                'MODULE_WEATHER_ENABLED=true',
                'MODULE_WEATHER_ENABLED',
            ],

            'empty unknown value' => [
                'UNKNOWN_VARIABLE=',
                'UNKNOWN_VARIABLE',
            ],

            'quoted empty unknown value' => [
                'UNKNOWN_VARIABLE=""',
                'UNKNOWN_VARIABLE',
            ],

            'unknown numeric zero' => [
                'UNKNOWN_VARIABLE=0',
                'UNKNOWN_VARIABLE',
            ],

            'unknown false literal' => [
                'UNKNOWN_VARIABLE=false',
                'UNKNOWN_VARIABLE',
            ],

            'unknown variable after valid variable' => [
                "APP_NAME=NomadeHome\nUNKNOWN_VARIABLE=value",
                'UNKNOWN_VARIABLE',
            ],

            'unknown variable before valid variable' => [
                "UNKNOWN_VARIABLE=value\nAPP_NAME=NomadeHome",
                'UNKNOWN_VARIABLE',
            ],

            'unknown variable between valid variables' => [
                "APP_NAME=NomadeHome\nUNKNOWN_VARIABLE=value\nAPP_ENV=local",
                'UNKNOWN_VARIABLE',
            ],

            'unknown variable after comment' => [
                "# Application settings\nUNKNOWN_VARIABLE=value",
                'UNKNOWN_VARIABLE',
            ],

            'unknown variable with inline comment' => [
                'UNKNOWN_VARIABLE=value # Comment',
                'UNKNOWN_VARIABLE',
            ],

            'unknown key sharing built-in prefix' => [
                'APP_NAME_BACKUP=Example',
                'APP_NAME_BACKUP',
            ],

            'operating system path in environment file' => [
                'PATH=example',
                'PATH',
            ],

            'system username in environment file' => [
                'USERNAME=example',
                'USERNAME',
            ],

            'lowercase built-in variable' => [
                'app_name=NomadeHome',
                'app_name',
            ],

            'mixed case built-in variable' => [
                'App_Name=NomadeHome',
                'App_Name',
            ],

            'Windows line endings' => [
                "APP_NAME=NomadeHome\r\nUNKNOWN_VARIABLE=value\r\n",
                'UNKNOWN_VARIABLE',
            ],

            'Unix line endings' => [
                "APP_NAME=NomadeHome\nUNKNOWN_VARIABLE=value\n",
                'UNKNOWN_VARIABLE',
            ],
        ];

        foreach (['.env', '.env.local'] as $filename) {
            foreach ($cases as $description => [$contents, $name]) {
                yield $filename . ' - ' . $description => [
                    $filename,
                    $contents,
                    $name,
                ];
            }
        }
    }

    /**
     * Provide registered required and optional application
     * variables for both supported environment files.
     *
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function registeredEnvironmentVariables(): iterable
    {
        $cases = [
            'weather API key' => [
                'WEATHER_API_KEY',
                'synthetic-key',
            ],

            'OpenAI API key' => [
                'OPENAI_API_KEY',
                'synthetic-key',
            ],

            'dashboard title' => [
                'DASHBOARD_TITLE',
                'NomadeHome',
            ],

            'clock format' => [
                'CLOCK_FORMAT',
                '24',
            ],

            'numeric zero' => [
                'SENSOR_ID',
                '0',
            ],

            'boolean string' => [
                'MODULE_ENABLED',
                'false',
            ],
        ];

        foreach (['.env', '.env.local'] as $filename) {
            foreach ([true, false] as $required) {
                $category = $required ? 'required' : 'optional';

                foreach ($cases as $description => [$name, $value]) {
                    yield $filename . ' - ' . $category . ' - ' . $description => [
                        $filename,
                        $name,
                        $value,
                        $required,
                    ];
                }
            }
        }
    }

    /**
     * Provide environment filenames participating in
     * application configuration loading.
     *
     * @return iterable<string, array{string}>
     */
    public static function environmentFilenames(): iterable
    {
        yield 'default environment file' => ['.env'];

        yield 'local environment file' => ['.env.local'];
    }
}
