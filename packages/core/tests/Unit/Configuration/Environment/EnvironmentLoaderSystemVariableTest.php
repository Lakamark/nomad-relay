<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verifies filtering of explicitly supplied system environment
 * variables against registered application environment keys.
 *
 * System variables unrelated to the application must be ignored
 * without preventing application startup.
 *
 * All environment values used in these tests are synthetic.
 */
final class EnvironmentLoaderSystemVariableTest extends EnvironmentLoaderTestCase
{
    /**
     * Ensure unregistered system variables are silently ignored
     * when using the default environment key collection.
     */
    #[DataProvider('unregisteredSystemVariables')]
    public function testIgnoresUnregisteredSystemVariable(
        string $name,
        string $value,
    ): void {
        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [$name => $value],
        );

        $this->assertSame([], $environment);
    }

    /**
     * Ensure built-in system variables remain available when
     * unrelated system variables are also supplied.
     */
    #[DataProvider('builtInSystemVariables')]
    public function testPreservesBuiltInSystemVariable(
        string $name,
        string $value,
    ): void {
        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'PATH' => '/usr/local/bin',
                $name => $value,
                'HOME' => '/home/developer',
                'UNKNOWN_SECRET' => 'synthetic-secret',
            ],
        );

        $this->assertSame(
            [$name => $value],
            $environment
        );
    }

    /**
     * Ensure explicitly registered required and optional
     * system variables are retained during filtering.
     */
    #[DataProvider('registeredSystemVariables')]
    public function testPreservesRegisteredSystemVariable(
        string $name,
        string $value,
        bool $required,
    ): void {
        $keys = new EnvironmentKeys(
            required: $required ? [$name] : [],
            optional: $required ? [] : [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'PATH' => '/usr/local/bin',
                $name => $value,
                'UNKNOWN_VARIABLE' => 'ignored',
            ],
        );

        $this->assertSame(
            [$name => $value],
            $environment
        );
    }

    /**
     * Ensure filtering preserves explicitly supplied values
     * without normalization or implicit type conversion.
     */
    #[DataProvider('preservedSystemValues')]
    public function testPreservesRegisteredSystemValuesExactly(
        string $value,
    ): void {
        $keys = new EnvironmentKeys(
            optional: ['CUSTOM_SETTING'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'CUSTOM_SETTING' => $value,
                'UNRELATED_VARIABLE' => 'ignored',
            ],
        );

        $this->assertSame(
            ['CUSTOM_SETTING' => $value],
            $environment
        );
    }

    /**
     * Ensure only registered variables are retained when
     * resolving a complete application configuration.
     */
    public function testFiltersMixedSystemEnvironment(): void
    {
        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
            optional: ['DASHBOARD_TITLE'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_NAME' => 'NomadeHome',
                'PATH' => '/usr/local/bin',
                'APP_ENV' => 'local',
                'USERNAME' => 'developer',
                'APP_DEBUG' => 'true',
                'HOME' => '/home/developer',
                'APP_TIMEZONE' => 'America/Toronto',
                'APP_LOCALE' => 'fr_CA',
                'WEATHER_API_KEY' => 'synthetic-key',
                'UNKNOWN_SECRET' => 'synthetic-secret',
                'DASHBOARD_TITLE' => 'Maison Québec',
            ],
        );

        $this->assertSame(
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'APP_TIMEZONE' => 'America/Toronto',
                'APP_LOCALE' => 'fr_CA',
                'WEATHER_API_KEY' => 'synthetic-key',
                'DASHBOARD_TITLE' => 'Maison Québec',
            ],
            $environment
        );
    }

    /**
     * Ensure allowed system variables retain precedence over
     * both default and local environment files.
     */
    public function testFilteredSystemVariablesRetainHighestPriority(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            <<<'ENV'
            APP_NAME=NomadRelay
            APP_ENV=production
            APP_DEBUG=false
            APP_LOCALE=en
            ENV
        );

        $this->writeEnvironmentFile(
            '.env.local',
            <<<'ENV'
            APP_NAME=NomadeHome
            APP_ENV=local
            APP_DEBUG=true
            ENV
        );

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_ENV' => 'testing',
                'APP_DEBUG' => '0',
                'UNKNOWN_VARIABLE' => 'ignored',
                'PATH' => '/usr/local/bin',
            ],
        );

        $this->assertSame(
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'testing',
                'APP_DEBUG' => '0',
                'APP_LOCALE' => 'en',
            ],
            $environment
        );
    }

    /**
     * Ensure unrelated system variables cannot affect valid
     * configuration loaded from environment files.
     */
    public function testUnregisteredSystemVariablesPreserveFileValues(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME=NomadRelay'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'APP_ENV=local'
        );

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'PATH' => '/usr/local/bin',
                'HOME' => '/home/developer',
                'UNKNOWN_VARIABLE' => 'ignored',
            ],
        );

        $this->assertSame(
            [
                'APP_NAME' => 'NomadRelay',
                'APP_ENV' => 'local',
            ],
            $environment
        );
    }

    /**
     * Ensure filtering does not modify the environment array
     * supplied by the caller.
     */
    public function testDoesNotModifySuppliedSystemEnvironment(): void
    {
        $systemEnvironment = [
            'APP_NAME' => 'NomadeHome',
            'PATH' => '/usr/local/bin',
            'UNKNOWN_SECRET' => 'synthetic-secret',
        ];

        $original = $systemEnvironment;

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $this->assertSame($original, $systemEnvironment);

        $this->assertSame(
            ['APP_NAME' => 'NomadeHome'],
            $environment
        );
    }

    /**
     * Ensure a common prefix does not implicitly authorize
     * related but unregistered environment variables.
     */
    public function testRequiresExactSystemVariableNameMatches(): void
    {
        $keys = new EnvironmentKeys(
            optional: ['API_KEY'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'API_KEY' => 'synthetic-key',
                'API_KEY_BACKUP' => 'ignored',
                'API_KEY_V2' => 'ignored',
                'MY_API_KEY' => 'ignored',
                'APP_NAME_BACKUP' => 'ignored',
            ],
        );

        $this->assertSame(
            ['API_KEY' => 'synthetic-key'],
            $environment
        );
    }

    /**
     * Ensure registration lookup remains case-sensitive
     * for explicitly supplied system environment arrays.
     */
    public function testFiltersSystemVariablesWithIncorrectCasing(): void
    {
        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_NAME' => 'NomadeHome',
                'app_name' => 'ignored',
                'App_Name' => 'ignored',
                'APP_Name' => 'ignored',
            ],
        );

        $this->assertSame(
            ['APP_NAME' => 'NomadeHome'],
            $environment
        );
    }

    /**
     * Ensure a misspelled system variable cannot satisfy
     * a required application variable registration.
     */
    public function testUnknownSystemVariableCannotSatisfyRequiredKey(): void
    {
        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable "WEATHER_API_KEY" is missing.'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WATHER_API_KEY' => 'synthetic-key',
            ],
        );
    }

    /**
     * Ensure an operating system variable can be explicitly
     * registered when required by the application.
     */
    public function testAllowsExplicitlyRegisteredOperatingSystemVariable(): void
    {
        $keys = new EnvironmentKeys(
            optional: ['HOME'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'HOME' => '/home/developer',
                'PATH' => '/usr/local/bin',
                'SHELL' => '/bin/bash',
            ],
        );

        $this->assertSame(
            ['HOME' => '/home/developer'],
            $environment
        );
    }

    /**
     * Ensure an explicitly empty system environment does not
     * introduce additional variables.
     */
    public function testAcceptsEmptyExplicitSystemEnvironment(): void
    {
        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame([], $environment);
    }

    /**
     * Ensure filtering preserves the original order of
     * recognized system environment variables.
     */
    public function testPreservesRecognizedSystemVariableOrder(): void
    {
        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'APP_LOCALE' => 'fr_CA',
                'PATH' => '/usr/local/bin',
                'APP_DEBUG' => 'false',
                'HOME' => '/home/developer',
                'APP_NAME' => 'NomadeHome',
            ],
        );

        $this->assertSame(
            [
                'APP_LOCALE' => 'fr_CA',
                'APP_DEBUG' => 'false',
                'APP_NAME' => 'NomadeHome',
            ],
            $environment
        );
    }

    /**
     * Provide unregistered operating system, server and
     * application-specific environment variables.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function unregisteredSystemVariables(): iterable
    {
        // Common operating system variables.

        yield 'system path' => ['PATH', '/usr/local/bin'];

        yield 'home directory' => ['HOME', '/home/developer'];

        yield 'temporary directory' => ['TEMP', '/tmp'];

        yield 'temporary files directory' => ['TMP', '/tmp'];

        yield 'system user' => ['USER', 'developer'];

        yield 'system language' => ['LANG', 'en_CA.UTF-8'];

        yield 'system shell' => ['SHELL', '/bin/bash'];

        yield 'current directory' => ['PWD', '/application'];

        // Windows environment variables.

        yield 'Windows username' => ['USERNAME', 'developer'];

        yield 'Windows user profile' => [
            'USERPROFILE',
            'C:\\Users\\developer',
        ];

        yield 'Windows system root' => [
            'SystemRoot',
            'C:\\Windows',
        ];

        yield 'Windows application data' => [
            'APPDATA',
            'C:\\Users\\developer\\AppData',
        ];

        yield 'Windows computer name' => [
            'COMPUTERNAME',
            'DEVELOPMENT-PC',
        ];

        yield 'Windows processor architecture' => [
            'PROCESSOR_ARCHITECTURE',
            'AMD64',
        ];

        // Server environment variables.

        yield 'server name' => ['SERVER_NAME', 'localhost'];

        yield 'server port' => ['SERVER_PORT', '8080'];

        yield 'document root' => ['DOCUMENT_ROOT', '/var/www'];

        yield 'request method' => ['REQUEST_METHOD', 'GET'];

        yield 'HTTP host' => ['HTTP_HOST', 'localhost'];

        // Unregistered application variables.

        yield 'unknown variable' => ['UNKNOWN_VARIABLE', 'example'];

        yield 'misspelled application name' => [
            'APP_NMAE',
            'NomadeHome',
        ];

        yield 'unregistered weather key' => [
            'WEATHER_API_KEY',
            'synthetic-key',
        ];

        yield 'unregistered OpenAI key' => [
            'OPENAI_API_KEY',
            'synthetic-key',
        ];

        yield 'unregistered application secret' => [
            'APP_SECRET',
            'synthetic-secret',
        ];

        yield 'unregistered database password' => [
            'DB_PASSWORD',
            'synthetic-password',
        ];

        yield 'unregistered database URL' => [
            'DATABASE_URL',
            'synthetic-connection',
        ];

        // Unusual but possible environment entries.

        yield 'lowercase variable' => ['app_name', 'ignored'];

        yield 'mixed case variable' => ['App_Name', 'ignored'];

        yield 'empty value' => ['UNKNOWN_EMPTY', ''];

        yield 'zero value' => ['UNKNOWN_ZERO', '0'];

        yield 'whitespace value' => ['UNKNOWN_SPACE', '   '];
    }

    /**
     * Provide built-in application environment variables.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function builtInSystemVariables(): iterable
    {
        yield 'application name' => [
            'APP_NAME',
            'NomadeHome',
        ];

        yield 'application environment' => [
            'APP_ENV',
            'production',
        ];

        yield 'application debug' => [
            'APP_DEBUG',
            'false',
        ];

        yield 'application timezone' => [
            'APP_TIMEZONE',
            'America/Toronto',
        ];

        yield 'application locale' => [
            'APP_LOCALE',
            'fr_CA',
        ];
    }

    /**
     * Provide explicitly registered application variables
     * for required and optional registration categories.
     *
     * @return iterable<string, array{string, string, bool}>
     */
    public static function registeredSystemVariables(): iterable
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

            'database host' => [
                'DB_HOST',
                'localhost',
            ],

            'dashboard title' => [
                'DASHBOARD_TITLE',
                'NomadeHome',
            ],

            'clock format' => [
                'CLOCK_FORMAT',
                '24',
            ],

            'module enabled' => [
                'MODULE_ENABLED',
                'true',
            ],

            'numeric sensor identifier' => [
                'SENSOR_ID',
                '0',
            ],
        ];

        foreach ([true, false] as $required) {
            $category = $required ? 'required' : 'optional';

            foreach ($cases as $description => [$name, $value]) {
                yield $category . ' - ' . $description => [
                    $name,
                    $value,
                    $required,
                ];
            }
        }
    }

    /**
     * Provide values that must remain unchanged after filtering.
     *
     * @return iterable<string, array{string}>
     */
    public static function preservedSystemValues(): iterable
    {
        yield 'empty string' => [''];

        yield 'single space' => [' '];

        yield 'multiple spaces' => ['     '];

        yield 'numeric zero' => ['0'];

        yield 'numeric one' => ['1'];

        yield 'false literal' => ['false'];

        yield 'true literal' => ['true'];

        yield 'null literal' => ['null'];

        yield 'tab character' => ["\t"];

        yield 'line break' => ["\n"];

        yield 'Windows line break' => ["\r\n"];

        yield 'surrounding whitespace' => ['  NomadeHome  '];

        yield 'accented characters' => ['Maison Québec'];

        yield 'special characters' => ['synthetic!@#$%=123'];

        yield 'literal dollar sign' => ['Dashboard $HOME'];
    }
}
