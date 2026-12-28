<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verifies required environment variable validation after
 * resolving all supported environment sources.
 *
 * Required variables must exist and contain at least one
 * non-whitespace character.
 *
 * Validation must preserve the original value and must not
 * expose sensitive contents through exception messages.
 */
final class EnvironmentLoaderRequiredKeyTest extends EnvironmentLoaderTestCase
{
    /**
     * Ensure missing required variables are rejected with
     * an explicit exception identifying the missing name.
     *
     * @param array<string, string> $systemEnvironment
     */
    #[DataProvider('missingRequiredVariables')]
    public function testRejectsMissingRequiredVariable(
        string $name,
        ?string $defaultContents,
        ?string $localContents,
        array $systemEnvironment,
    ): void {
        $this->createEnvironmentFiles(
            $defaultContents,
            $localContents
        );

        $keys = new EnvironmentKeys(
            required: [$name],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Required environment variable "%s" is missing.',
                $name
            )
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );
    }

    /**
     * Ensure explicitly supplied blank required variables
     * are rejected after environment source resolution.
     *
     * @param array<string, string> $systemEnvironment
     */
    #[DataProvider('blankRequiredVariables')]
    public function testRejectsBlankRequiredVariable(
        ?string $defaultContents,
        ?string $localContents,
        array $systemEnvironment,
    ): void {
        $this->createEnvironmentFiles(
            $defaultContents,
            $localContents
        );

        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable "WEATHER_API_KEY" must not be blank.'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );
    }

    /**
     * Ensure valid required variables are accepted from any
     * supported environment source without value normalization.
     *
     * @param array<string, string> $systemEnvironment
     */
    #[DataProvider('validRequiredVariables')]
    public function testAcceptsValidRequiredVariable(
        ?string $defaultContents,
        ?string $localContents,
        array $systemEnvironment,
        string $expected,
    ): void {
        $this->createEnvironmentFiles(
            $defaultContents,
            $localContents
        );

        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );

        $this->assertArrayHasKey(
            'WEATHER_API_KEY',
            $environment
        );

        $this->assertSame(
            $expected,
            $environment['WEATHER_API_KEY']
        );
    }

    /**
     * Ensure multiple required variables can be resolved
     * independently from different environment sources.
     */
    public function testResolvesRequiredVariablesFromMultipleSources(): void
    {
        $this->writeEnvironmentFile(
            '.env',
            'DASHBOARD_TITLE=NomadeHome'
        );

        $this->writeEnvironmentFile(
            '.env.local',
            'WEATHER_API_KEY=local-weather-key'
        );

        $keys = new EnvironmentKeys(
            required: [
                'DASHBOARD_TITLE',
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
            ],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'OPENAI_API_KEY' => 'system-openai-key',
            ],
        );

        $this->assertSame(
            [
                'DASHBOARD_TITLE' => 'NomadeHome',
                'WEATHER_API_KEY' => 'local-weather-key',
                'OPENAI_API_KEY' => 'system-openai-key',
            ],
            $environment
        );
    }

    /**
     * Ensure the first missing required variable is reported
     * according to its original registration order.
     */
    public function testReportsFirstMissingRequiredVariable(): void
    {
        $keys = new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
                'DATABASE_URL',
            ],
        );

        $loader = new EnvironmentLoader($keys);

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
     * Ensure validation continues after successfully resolving
     * earlier required variables.
     */
    public function testReportsMissingRequiredVariableAfterValidVariable(): void
    {
        $keys = new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
                'DATABASE_URL',
            ],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable "OPENAI_API_KEY" is missing.'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => 'valid-key',
            ],
        );
    }

    /**
     * Ensure blank required variables are reported before
     * later missing registrations.
     */
    public function testReportsFirstInvalidRequiredVariableInRegistrationOrder(): void
    {
        $keys = new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
            ],
        );

        $loader = new EnvironmentLoader($keys);

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable "WEATHER_API_KEY" must not be blank.'
        );

        $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => '',
            ],
        );
    }

    /**
     * Ensure optional variables are not subject to required
     * environment variable validation.
     */
    public function testAllowsMissingOptionalVariables(): void
    {
        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
            optional: ['DASHBOARD_TITLE'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'WEATHER_API_KEY' => 'valid-key',
            ],
        );

        $this->assertSame(
            ['WEATHER_API_KEY' => 'valid-key'],
            $environment
        );

        $this->assertArrayNotHasKey(
            'DASHBOARD_TITLE',
            $environment
        );
    }

    /**
     * Ensure optional variables may explicitly contain
     * empty or whitespace-only values.
     */
    #[DataProvider('blankOptionalValues')]
    public function testAllowsBlankOptionalVariables(
        string $value,
    ): void {
        $keys = new EnvironmentKeys(
            optional: ['DASHBOARD_TITLE'],
        );

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [
                'DASHBOARD_TITLE' => $value,
            ],
        );

        $this->assertSame(
            ['DASHBOARD_TITLE' => $value],
            $environment
        );
    }

    /**
     * Ensure built-in environment variables retain their
     * existing default-value behavior.
     */
    public function testDoesNotRequireBuiltInVariables(): void
    {
        $keys = new EnvironmentKeys();

        $loader = new EnvironmentLoader($keys);

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame([], $environment);
    }

    /**
     * Provide missing required environment variables across
     * different combinations of configuration sources.
     *
     * @return iterable<string, array{
     *     string,
     *     string|null,
     *     string|null,
     *     array<string, string>
     * }>
     */
    public static function missingRequiredVariables(): iterable
    {
        yield 'missing weather API key' => [
            'WEATHER_API_KEY',
            null,
            null,
            [],
        ];

        yield 'missing OpenAI API key' => [
            'OPENAI_API_KEY',
            null,
            null,
            [],
        ];

        yield 'missing database URL' => [
            'DATABASE_URL',
            null,
            null,
            [],
        ];

        yield 'missing application secret' => [
            'APP_SECRET',
            null,
            null,
            [],
        ];

        yield 'empty default file' => [
            'WEATHER_API_KEY',
            '',
            null,
            [],
        ];

        yield 'empty local file' => [
            'WEATHER_API_KEY',
            null,
            '',
            [],
        ];

        yield 'both files empty' => [
            'WEATHER_API_KEY',
            '',
            '',
            [],
        ];

        yield 'unrelated default variable' => [
            'WEATHER_API_KEY',
            'APP_NAME=NomadRelay',
            null,
            [],
        ];

        yield 'unrelated local variable' => [
            'WEATHER_API_KEY',
            null,
            'APP_ENV=local',
            [],
        ];

        yield 'unrelated system variable' => [
            'WEATHER_API_KEY',
            null,
            null,
            ['APP_DEBUG' => 'false'],
        ];

        yield 'commented required variable' => [
            'WEATHER_API_KEY',
            '# WEATHER_API_KEY=example',
            null,
            [],
        ];

        yield 'missing from all available sources' => [
            'WEATHER_API_KEY',
            'APP_NAME=NomadRelay',
            'APP_ENV=local',
            ['APP_LOCALE' => 'fr_CA'],
        ];
    }

    /**
     * Provide blank required environment values, including
     * higher-priority overrides of previously valid values.
     *
     * @return iterable<string, array{
     *     string|null,
     *     string|null,
     *     array<string, string>
     * }>
     */
    public static function blankRequiredVariables(): iterable
    {
        yield 'empty default value' => [
            'WEATHER_API_KEY=',
            null,
            [],
        ];

        yield 'empty double quoted default value' => [
            'WEATHER_API_KEY=""',
            null,
            [],
        ];

        yield 'empty single quoted default value' => [
            "WEATHER_API_KEY=''",
            null,
            [],
        ];

        yield 'quoted whitespace in default file' => [
            'WEATHER_API_KEY="   "',
            null,
            [],
        ];

        yield 'empty local value' => [
            null,
            'WEATHER_API_KEY=',
            [],
        ];

        yield 'quoted whitespace in local file' => [
            null,
            'WEATHER_API_KEY="   "',
            [],
        ];

        yield 'empty system value' => [
            null,
            null,
            ['WEATHER_API_KEY' => ''],
        ];

        yield 'single system space' => [
            null,
            null,
            ['WEATHER_API_KEY' => ' '],
        ];

        yield 'multiple system spaces' => [
            null,
            null,
            ['WEATHER_API_KEY' => '     '],
        ];

        yield 'system tab' => [
            null,
            null,
            ['WEATHER_API_KEY' => "\t"],
        ];

        yield 'system line break' => [
            null,
            null,
            ['WEATHER_API_KEY' => "\n"],
        ];

        yield 'system Windows line break' => [
            null,
            null,
            ['WEATHER_API_KEY' => "\r\n"],
        ];

        yield 'mixed system whitespace' => [
            null,
            null,
            ['WEATHER_API_KEY' => " \t\r\n "],
        ];

        yield 'empty local overrides valid default' => [
            'WEATHER_API_KEY=default-key',
            'WEATHER_API_KEY=',
            [],
        ];

        yield 'empty system overrides valid default' => [
            'WEATHER_API_KEY=default-key',
            null,
            ['WEATHER_API_KEY' => ''],
        ];

        yield 'empty system overrides valid local' => [
            null,
            'WEATHER_API_KEY=local-key',
            ['WEATHER_API_KEY' => ''],
        ];

        yield 'blank system overrides both valid files' => [
            'WEATHER_API_KEY=default-key',
            'WEATHER_API_KEY=local-key',
            ['WEATHER_API_KEY' => '   '],
        ];
    }

    /**
     * Provide valid required variable values and verify that
     * validation occurs after resolving source precedence.
     *
     * @return iterable<string, array{
     *     string|null,
     *     string|null,
     *     array<string, string>,
     *     string
     * }>
     */
    public static function validRequiredVariables(): iterable
    {
        yield 'default file only' => [
            'WEATHER_API_KEY=default-key',
            null,
            [],
            'default-key',
        ];

        yield 'local file only' => [
            null,
            'WEATHER_API_KEY=local-key',
            [],
            'local-key',
        ];

        yield 'system only' => [
            null,
            null,
            ['WEATHER_API_KEY' => 'system-key'],
            'system-key',
        ];

        yield 'numeric zero' => [
            null,
            null,
            ['WEATHER_API_KEY' => '0'],
            '0',
        ];

        yield 'numeric one' => [
            null,
            null,
            ['WEATHER_API_KEY' => '1'],
            '1',
        ];

        yield 'false literal' => [
            null,
            null,
            ['WEATHER_API_KEY' => 'false'],
            'false',
        ];

        yield 'true literal' => [
            null,
            null,
            ['WEATHER_API_KEY' => 'true'],
            'true',
        ];

        yield 'null literal remains a string' => [
            null,
            null,
            ['WEATHER_API_KEY' => 'null'],
            'null',
        ];

        yield 'preserve surrounding whitespace' => [
            null,
            null,
            ['WEATHER_API_KEY' => '  valid-key  '],
            '  valid-key  ',
        ];

        yield 'preserve special characters' => [
            null,
            null,
            ['WEATHER_API_KEY' => 'synthetic!@#$%=123'],
            'synthetic!@#$%=123',
        ];

        yield 'valid local overrides empty default' => [
            'WEATHER_API_KEY=',
            'WEATHER_API_KEY=local-key',
            [],
            'local-key',
        ];

        yield 'valid system overrides empty default' => [
            'WEATHER_API_KEY=',
            null,
            ['WEATHER_API_KEY' => 'system-key'],
            'system-key',
        ];

        yield 'valid system overrides empty local' => [
            null,
            'WEATHER_API_KEY=',
            ['WEATHER_API_KEY' => 'system-key'],
            'system-key',
        ];

        yield 'valid system overrides both empty files' => [
            'WEATHER_API_KEY=',
            'WEATHER_API_KEY=',
            ['WEATHER_API_KEY' => 'system-key'],
            'system-key',
        ];

        yield 'local overrides valid default' => [
            'WEATHER_API_KEY=default-key',
            'WEATHER_API_KEY=local-key',
            [],
            'local-key',
        ];

        yield 'system overrides all sources' => [
            'WEATHER_API_KEY=default-key',
            'WEATHER_API_KEY=local-key',
            ['WEATHER_API_KEY' => 'system-key'],
            'system-key',
        ];
    }

    /**
     * Provide optional values that must remain valid even
     * when explicitly empty or composed of whitespace.
     *
     * @return iterable<string, array{string}>
     */
    public static function blankOptionalValues(): iterable
    {
        yield 'empty string' => [''];

        yield 'single space' => [' '];

        yield 'multiple spaces' => ['   '];

        yield 'tab character' => ["\t"];

        yield 'line break' => ["\n"];

        yield 'Windows line break' => ["\r\n"];

        yield 'mixed whitespace' => [" \t\r\n "];
    }

    /**
     * Create the requested environment files while preserving
     * the distinction between missing and empty files.
     */
    private function createEnvironmentFiles(
        ?string $defaultContents,
        ?string $localContents,
    ): void {
        if ($defaultContents !== null) {
            $this->writeEnvironmentFile('.env', $defaultContents);
        }

        if ($localContents !== null) {
            $this->writeEnvironmentFile('.env.local', $localContents);
        }
    }
}
