<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration;

use NomadRelay\Configuration\EnvironmentLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Verifies environment loading using isolated temporary
 * application directories.
 *
 * Tests explicitly supply system variables to remain independent
 * of the current machine and process environment.
 */
final class EnvironmentLoaderTest extends TestCase
{
    private string $directory;

    /**
     * Create an isolated application directory for each test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'nomad-relay-environment-'
            . bin2hex(random_bytes(16));

        if (!mkdir($this->directory, 0700)) {
            throw new RuntimeException(
                'Unable to create the temporary environment directory.'
            );
        }
    }


    /**
     * Remove temporary environment files and the isolated
     * application directory after each test.
     */
    protected function tearDown(): void
    {
        try {
            if (!isset($this->directory) || !is_dir($this->directory)) {
                return;
            }

            foreach (['.env', '.env.local', '.env.example'] as $filename) {
                $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

                if (is_file($path)) {
                    unlink($path);
                }
            }

            rmdir($this->directory);
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Ensure applications can load without environment files
     * when no system variables are supplied.
     */
    public function testLoadsWithoutEnvironmentFiles(): void
    {
        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame([], $environment);
    }

    /**
     * Ensure explicitly supplied system environment variables
     * are preserved without normalization or type conversion.
     *
     * @param array<string, string> $systemEnvironment
     */
    #[DataProvider('explicitSystemEnvironments')]
    public function testPreservesExplicitSystemEnvironment(
        array $systemEnvironment,
    ): void {
        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $this->assertSame($systemEnvironment, $environment);
    }

    /**
     * Ensure environment files are parsed correctly while
     * preserving their resulting string values.
     *
     * @param array<string, string> $expected
     */
    #[DataProvider('validEnvironmentFiles')]
    public function testLoadsEnvironmentFile(
        string $contents,
        array $expected,
    ): void {
        $this->writeEnvironmentFile('.env', $contents);

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame($expected, $environment);
    }

    /**
     * Ensure a local environment file can be loaded independently
     * when the default environment file does not exist.
     *
     * @param array<string, string> $expected
     */
    #[DataProvider('localEnvironmentFiles')]
    public function testLoadsLocalEnvironmentFileIndependently(
        string $contents,
        array $expected,
    ): void {
        $this->writeEnvironmentFile('.env.local', $contents);

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame($expected, $environment);
    }

    /**
     * Ensure environment sources are applied in ascending order
     * of priority: default file, local file and system variables.
     *
     * @param array<string, string> $systemEnvironment
     * @param array<string, string> $expected
     */
    #[DataProvider('environmentPrecedenceCases')]
    public function testRespectsEnvironmentSourcePrecedence(
        string $defaultContents,
        string $localContents,
        array $systemEnvironment,
        array $expected,
    ): void {
        $this->writeEnvironmentFile('.env', $defaultContents);
        $this->writeEnvironmentFile('.env.local', $localContents);

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $this->assertSame($expected, $environment);
    }

    /**
     * Ensure environment example files never participate in
     * application configuration loading.
     *
     * Example files are documentation templates intended for
     * developers and must never influence runtime behavior.
     *
     * @param array<string, string> $systemEnvironment
     * @param array<string, string> $expected
     */
    #[DataProvider('ignoredEnvironmentExampleFiles')]
    public function testIgnoresEnvironmentExampleFile(
        string $exampleContents,
        ?string $defaultContents,
        ?string $localContents,
        array $systemEnvironment,
        array $expected,
    ): void {
        $this->writeEnvironmentFile('.env.example', $exampleContents);

        if ($defaultContents !== null) {
            $this->writeEnvironmentFile('.env', $defaultContents);
        }

        if ($localContents !== null) {
            $this->writeEnvironmentFile('.env.local', $localContents);
        }

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $this->assertSame($expected, $environment);
    }

    /**
     * Provide explicit system environment values that must remain
     * unchanged during environment loading.
     *
     * @return iterable<string, array{array<string, string>}>
     */
    public static function explicitSystemEnvironments(): iterable
    {
        yield 'application name' => [
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'application environment' => [
            ['APP_ENV' => 'development'],
        ];

        yield 'application debug' => [
            ['APP_DEBUG' => 'true'],
        ];

        yield 'application timezone' => [
            ['APP_TIMEZONE' => 'America/Toronto'],
        ];

        yield 'application locale' => [
            ['APP_LOCALE' => 'fr_CA'],
        ];

        yield 'empty string' => [
            ['APP_NAME' => ''],
        ];

        yield 'numeric zero as string' => [
            ['APP_DEBUG' => '0'],
        ];

        yield 'numeric one as string' => [
            ['APP_DEBUG' => '1'],
        ];

        yield 'false as string' => [
            ['APP_DEBUG' => 'false'],
        ];

        yield 'preserve surrounding whitespace' => [
            ['APP_NAME' => '  NomadeHome  '],
        ];

        yield 'preserve internal whitespace' => [
            ['APP_NAME' => 'Nomade  Home'],
        ];

        yield 'preserve uppercase values' => [
            ['APP_ENV' => 'PRODUCTION'],
        ];

        yield 'preserve accented characters' => [
            ['APP_NAME' => 'Maison Québec'],
        ];

        yield 'preserve special characters' => [
            ['APP_NAME' => 'NomadeHome & Dashboard #1'],
        ];

        yield 'preserve equals signs' => [
            ['APP_NAME' => 'Dashboard=Home'],
        ];

        yield 'preserve dollar signs' => [
            ['APP_NAME' => 'Dashboard $HOME'],
        ];

        yield 'preserve line breaks' => [
            ['APP_NAME' => "Nomade\nHome"],
        ];

        yield 'preserve tab characters' => [
            ['APP_NAME' => "\tNomadeHome\t"],
        ];

        yield 'preserve invalid values for later validation' => [
            ['APP_DEBUG' => 'invalid'],
        ];

        yield 'multiple application variables' => [
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'APP_TIMEZONE' => 'America/Toronto',
                'APP_LOCALE' => 'fr_CA',
            ],
        ];
    }

    /**
     * Provide valid environment file contents and their expected
     * parsed string values.
     *
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function validEnvironmentFiles(): iterable
    {
        yield 'application name' => [
            'APP_NAME=NomadeHome',
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'application environment' => [
            'APP_ENV=development',
            ['APP_ENV' => 'development'],
        ];

        yield 'application debug' => [
            'APP_DEBUG=true',
            ['APP_DEBUG' => 'true'],
        ];

        yield 'application timezone' => [
            'APP_TIMEZONE=America/Toronto',
            ['APP_TIMEZONE' => 'America/Toronto'],
        ];

        yield 'application locale' => [
            'APP_LOCALE=fr_CA',
            ['APP_LOCALE' => 'fr_CA'],
        ];

        yield 'empty file' => [
            '',
            [],
        ];

        yield 'blank lines only' => [
            "\n\n\n",
            [],
        ];

        yield 'comments only' => [
            "# Application configuration\n# Local settings\n",
            [],
        ];

        yield 'empty value' => [
            'APP_NAME=',
            ['APP_NAME' => ''],
        ];

        yield 'empty double quoted value' => [
            'APP_NAME=""',
            ['APP_NAME' => ''],
        ];

        yield 'empty single quoted value' => [
            "APP_NAME=''",
            ['APP_NAME' => ''],
        ];

        yield 'numeric zero remains a string' => [
            'APP_DEBUG=0',
            ['APP_DEBUG' => '0'],
        ];

        yield 'numeric one remains a string' => [
            'APP_DEBUG=1',
            ['APP_DEBUG' => '1'],
        ];

        yield 'false remains a string' => [
            'APP_DEBUG=false',
            ['APP_DEBUG' => 'false'],
        ];

        yield 'null remains a string' => [
            'APP_NAME=null',
            ['APP_NAME' => 'null'],
        ];

        yield 'double quoted application name' => [
            'APP_NAME="Nomade Home"',
            ['APP_NAME' => 'Nomade Home'],
        ];

        yield 'single quoted application name' => [
            "APP_NAME='Nomade Home'",
            ['APP_NAME' => 'Nomade Home'],
        ];

        yield 'quoted surrounding whitespace' => [
            'APP_NAME="  NomadeHome  "',
            ['APP_NAME' => '  NomadeHome  '],
        ];

        yield 'consecutive internal spaces' => [
            'APP_NAME="Nomade  Home"',
            ['APP_NAME' => 'Nomade  Home'],
        ];

        yield 'accented characters' => [
            'APP_NAME="Maison Québec"',
            ['APP_NAME' => 'Maison Québec'],
        ];

        yield 'unicode characters' => [
            'APP_NAME="Maison 🏠"',
            ['APP_NAME' => 'Maison 🏠'],
        ];

        yield 'quoted hash character' => [
            'APP_NAME="Dashboard #1"',
            ['APP_NAME' => 'Dashboard #1'],
        ];

        yield 'quoted equals sign' => [
            'APP_NAME="Dashboard=Home"',
            ['APP_NAME' => 'Dashboard=Home'],
        ];

        yield 'quoted special characters' => [
            'APP_NAME="NomadeHome & Dashboard!"',
            ['APP_NAME' => 'NomadeHome & Dashboard!'],
        ];

        yield 'literal dollar sign inside single quotes' => [
            "APP_NAME='Dashboard \$HOME'",
            ['APP_NAME' => 'Dashboard $HOME'],
        ];

        yield 'inline comment' => [
            'APP_ENV=local # Development environment',
            ['APP_ENV' => 'local'],
        ];

        yield 'comment before variable' => [
            "# Application name\nAPP_NAME=NomadeHome",
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'comment after variable' => [
            "APP_NAME=NomadeHome\n# End of configuration",
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'leading blank lines' => [
            "\n\nAPP_NAME=NomadeHome",
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'trailing blank lines' => [
            "APP_NAME=NomadeHome\n\n",
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'Unix line endings' => [
            "APP_NAME=NomadeHome\nAPP_ENV=local\n",
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
            ],
        ];

        yield 'Windows line endings' => [
            "APP_NAME=NomadeHome\r\nAPP_ENV=local\r\n",
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
            ],
        ];

        yield 'without final newline' => [
            "APP_NAME=NomadeHome\nAPP_DEBUG=false",
            [
                'APP_NAME' => 'NomadeHome',
                'APP_DEBUG' => 'false',
            ],
        ];

        yield 'multiple variables separated by blank lines' => [
            "APP_NAME=NomadeHome\n\nAPP_ENV=local\n\nAPP_DEBUG=true",
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
            ],
        ];

        yield 'invalid application value preserved for later validation' => [
            'APP_DEBUG=invalid',
            ['APP_DEBUG' => 'invalid'],
        ];

        yield 'complete application configuration' => [
            <<<'ENV'
        # Application settings
        APP_NAME="NomadeHome"
        APP_ENV=local
        APP_DEBUG=true

        # Regional settings
        APP_TIMEZONE=America/Toronto
        APP_LOCALE=fr_CA
        ENV,
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'APP_TIMEZONE' => 'America/Toronto',
                'APP_LOCALE' => 'fr_CA',
            ],
        ];

        yield 'production application configuration' => [
            <<<'ENV'
        APP_NAME="NomadRelay"
        APP_ENV=production
        APP_DEBUG=false
        APP_TIMEZONE=UTC
        APP_LOCALE=en
        ENV,
            [
                'APP_NAME' => 'NomadRelay',
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_TIMEZONE' => 'UTC',
                'APP_LOCALE' => 'en',
            ],
        ];
    }

    /**
     * Provide local environment files that can be loaded without
     * requiring a default environment file.
     *
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function localEnvironmentFiles(): iterable
    {
        yield 'local application name' => [
            'APP_NAME=NomadeHome',
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'local application environment' => [
            'APP_ENV=local',
            ['APP_ENV' => 'local'],
        ];

        yield 'local debug enabled' => [
            'APP_DEBUG=true',
            ['APP_DEBUG' => 'true'],
        ];

        yield 'local timezone' => [
            'APP_TIMEZONE=America/Toronto',
            ['APP_TIMEZONE' => 'America/Toronto'],
        ];

        yield 'local locale' => [
            'APP_LOCALE=fr_CA',
            ['APP_LOCALE' => 'fr_CA'],
        ];

        yield 'empty local file' => [
            '',
            [],
        ];

        yield 'local comments only' => [
            "# Local configuration\n",
            [],
        ];

        yield 'local empty value' => [
            'APP_NAME=',
            ['APP_NAME' => ''],
        ];

        yield 'local numeric zero' => [
            'APP_DEBUG=0',
            ['APP_DEBUG' => '0'],
        ];

        yield 'local quoted value' => [
            'APP_NAME="Maison Québec"',
            ['APP_NAME' => 'Maison Québec'],
        ];

        yield 'local Windows line endings' => [
            "APP_ENV=local\r\nAPP_DEBUG=true\r\n",
            [
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
            ],
        ];

        yield 'complete local configuration' => [
            <<<'ENV'
        APP_NAME="NomadeHome"
        APP_ENV=local
        APP_DEBUG=true
        APP_TIMEZONE=America/Toronto
        APP_LOCALE=fr_CA
        ENV,
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'APP_TIMEZONE' => 'America/Toronto',
                'APP_LOCALE' => 'fr_CA',
            ],
        ];
    }

    /**
     * Provide environment sources and their expected resolved values.
     *
     * System variables have the highest priority, followed by local
     * environment values and default environment values.
     *
     * @return iterable<string, array{
     *     string,
     *     string,
     *     array<string, string>,
     *     array<string, string>
     * }>
     */
    public static function environmentPrecedenceCases(): iterable
    {
        yield 'local overrides default application name' => [
            'APP_NAME=NomadRelay',
            'APP_NAME=NomadeHome',
            [],
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'local overrides default environment' => [
            'APP_ENV=production',
            'APP_ENV=local',
            [],
            ['APP_ENV' => 'local'],
        ];

        yield 'local overrides default debug' => [
            'APP_DEBUG=false',
            'APP_DEBUG=true',
            [],
            ['APP_DEBUG' => 'true'],
        ];

        yield 'local overrides default timezone' => [
            'APP_TIMEZONE=UTC',
            'APP_TIMEZONE=America/Toronto',
            [],
            ['APP_TIMEZONE' => 'America/Toronto'],
        ];

        yield 'local overrides default locale' => [
            'APP_LOCALE=en',
            'APP_LOCALE=fr_CA',
            [],
            ['APP_LOCALE' => 'fr_CA'],
        ];

        yield 'local adds a new variable' => [
            'APP_NAME=NomadRelay',
            'APP_DEBUG=true',
            [],
            [
                'APP_NAME' => 'NomadRelay',
                'APP_DEBUG' => 'true',
            ],
        ];

        yield 'local preserves unrelated default variables' => [
            "APP_NAME=NomadRelay\nAPP_ENV=production",
            'APP_ENV=local',
            [],
            [
                'APP_NAME' => 'NomadRelay',
                'APP_ENV' => 'local',
            ],
        ];

        yield 'empty local file preserves default values' => [
            'APP_NAME=NomadRelay',
            '',
            [],
            ['APP_NAME' => 'NomadRelay'],
        ];

        yield 'local comments preserve default values' => [
            'APP_ENV=production',
            '# Local settings',
            [],
            ['APP_ENV' => 'production'],
        ];

        yield 'empty local value overrides default value' => [
            'APP_NAME=NomadRelay',
            'APP_NAME=',
            [],
            ['APP_NAME' => ''],
        ];

        yield 'local zero overrides enabled debug' => [
            'APP_DEBUG=true',
            'APP_DEBUG=0',
            [],
            ['APP_DEBUG' => '0'],
        ];

        yield 'local false overrides enabled debug' => [
            'APP_DEBUG=true',
            'APP_DEBUG=false',
            [],
            ['APP_DEBUG' => 'false'],
        ];

        yield 'local preserves quoted whitespace' => [
            'APP_NAME=NomadRelay',
            'APP_NAME="  NomadeHome  "',
            [],
            ['APP_NAME' => '  NomadeHome  '],
        ];

        yield 'system overrides default value' => [
            'APP_ENV=production',
            '',
            ['APP_ENV' => 'testing'],
            ['APP_ENV' => 'testing'],
        ];

        yield 'system overrides local value' => [
            '',
            'APP_ENV=local',
            ['APP_ENV' => 'testing'],
            ['APP_ENV' => 'testing'],
        ];

        yield 'system overrides both files' => [
            'APP_NAME=NomadRelay',
            'APP_NAME=NomadeHome',
            ['APP_NAME' => 'ServerDashboard'],
            ['APP_NAME' => 'ServerDashboard'],
        ];

        yield 'system empty string overrides both files' => [
            'APP_NAME=NomadRelay',
            'APP_NAME=NomadeHome',
            ['APP_NAME' => ''],
            ['APP_NAME' => ''],
        ];

        yield 'system zero overrides both files' => [
            'APP_DEBUG=true',
            'APP_DEBUG=1',
            ['APP_DEBUG' => '0'],
            ['APP_DEBUG' => '0'],
        ];

        yield 'system false overrides both files' => [
            'APP_DEBUG=true',
            'APP_DEBUG=on',
            ['APP_DEBUG' => 'false'],
            ['APP_DEBUG' => 'false'],
        ];

        yield 'system preserves surrounding whitespace' => [
            'APP_NAME=NomadRelay',
            'APP_NAME=NomadeHome',
            ['APP_NAME' => '  ServerDashboard  '],
            ['APP_NAME' => '  ServerDashboard  '],
        ];

        yield 'system adds a new variable' => [
            'APP_NAME=NomadRelay',
            'APP_ENV=local',
            ['APP_DEBUG' => 'true'],
            [
                'APP_NAME' => 'NomadRelay',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
            ],
        ];

        yield 'each source provides a distinct variable' => [
            'APP_NAME=NomadRelay',
            'APP_LOCALE=fr_CA',
            ['APP_TIMEZONE' => 'America/Toronto'],
            [
                'APP_NAME' => 'NomadRelay',
                'APP_LOCALE' => 'fr_CA',
                'APP_TIMEZONE' => 'America/Toronto',
            ],
        ];

        yield 'system overrides one variable and preserves others' => [
            "APP_NAME=NomadRelay\nAPP_ENV=production",
            "APP_NAME=NomadeHome\nAPP_LOCALE=fr_CA",
            ['APP_ENV' => 'testing'],
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'testing',
                'APP_LOCALE' => 'fr_CA',
            ],
        ];

        yield 'invalid system value remains available for validation' => [
            'APP_DEBUG=false',
            'APP_DEBUG=true',
            ['APP_DEBUG' => 'invalid'],
            ['APP_DEBUG' => 'invalid'],
        ];

        yield 'empty sources' => [
            '',
            '',
            [],
            [],
        ];

        yield 'complete configuration with mixed precedence' => [
            <<<'ENV'
        APP_NAME=NomadRelay
        APP_ENV=production
        APP_DEBUG=false
        APP_TIMEZONE=UTC
        APP_LOCALE=en
        ENV,
            <<<'ENV'
        APP_NAME=NomadeHome
        APP_ENV=local
        APP_DEBUG=true
        APP_TIMEZONE=America/Toronto
        ENV,
            [
                'APP_ENV' => 'testing',
                'APP_DEBUG' => '0',
            ],
            [
                'APP_NAME' => 'NomadeHome',
                'APP_ENV' => 'testing',
                'APP_DEBUG' => '0',
                'APP_TIMEZONE' => 'America/Toronto',
                'APP_LOCALE' => 'en',
            ],
        ];
    }

    /**
     * Provide environment example files that must be ignored
     * regardless of their contents or other environment sources.
     *
     * @return iterable<string, array{
     *     string,
     *     string|null,
     *     string|null,
     *     array<string, string>,
     *     array<string, string>
     * }>
     */
    public static function ignoredEnvironmentExampleFiles(): iterable
    {
        yield 'example file only' => [
            'APP_NAME=Example',
            null,
            null,
            [],
            [],
        ];

        yield 'empty example file' => [
            '',
            null,
            null,
            [],
            [],
        ];

        yield 'example containing comments' => [
            "# Example configuration\n",
            null,
            null,
            [],
            [],
        ];

        yield 'example does not provide fallback values' => [
            'APP_LOCALE=fr_CA',
            'APP_NAME=NomadeHome',
            null,
            [],
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'example cannot override default file' => [
            'APP_NAME=Example',
            'APP_NAME=NomadRelay',
            null,
            [],
            ['APP_NAME' => 'NomadRelay'],
        ];

        yield 'example cannot override local file' => [
            'APP_NAME=Example',
            null,
            'APP_NAME=NomadeHome',
            [],
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'example cannot override system variables' => [
            'APP_ENV=development',
            null,
            null,
            ['APP_ENV' => 'production'],
            ['APP_ENV' => 'production'],
        ];

        yield 'example cannot enable debug mode' => [
            'APP_DEBUG=true',
            'APP_DEBUG=false',
            null,
            [],
            ['APP_DEBUG' => 'false'],
        ];

        yield 'example cannot replace an explicit empty value' => [
            'APP_NAME=Example',
            'APP_NAME=',
            null,
            [],
            ['APP_NAME' => ''],
        ];

        yield 'example ignored with empty default file' => [
            'APP_NAME=Example',
            '',
            null,
            [],
            [],
        ];

        yield 'malformed example file' => [
            'APP_NAME="Unclosed string',
            null,
            null,
            [],
            [],
        ];

        yield 'malformed example with valid default file' => [
            'APP_NAME="Unclosed string',
            'APP_NAME=NomadeHome',
            null,
            [],
            ['APP_NAME' => 'NomadeHome'],
        ];

        yield 'example containing unknown variables' => [
            'UNKNOWN_VARIABLE=example',
            null,
            null,
            [],
            [],
        ];

        yield 'complete example configuration' => [
            <<<'ENV'
        APP_NAME=NomadRelay
        APP_ENV=production
        APP_DEBUG=false
        APP_TIMEZONE=America/Toronto
        APP_LOCALE=en
        ENV,
            null,
            null,
            [],
            [],
        ];

        yield 'example ignored with all runtime sources' => [
            <<<'ENV'
        APP_NAME=Example
        APP_ENV=production
        APP_DEBUG=false
        APP_TIMEZONE=UTC
        APP_LOCALE=en
        ENV,
            'APP_NAME=NomadRelay',
            'APP_ENV=local',
            ['APP_DEBUG' => 'true'],
            [
                'APP_NAME' => 'NomadRelay',
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
            ],
        ];
    }

    /**
     * Create an environment file inside the isolated application
     * directory without modifying the actual project environment.
     *
     * @throws RuntimeException If the file cannot be written.
     */
    private function writeEnvironmentFile(
        string $filename,
        string $contents,
    ): void {
        $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

        $written = file_put_contents($path, $contents);

        if ($written === false || $written !== strlen($contents)) {
            throw new RuntimeException(
                'Unable to write the temporary environment file: ' . $filename
            );
        }
    }
}
