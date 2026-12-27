<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\Environment;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies application configuration defaults, normalization
 * and validation rules.
 */
final class ApplicationConfigTest extends TestCase
{
    /**
     * Ensures the application provides safe defaults when no
     * environment variables are supplied.
     */
    public function testUsesDefaultValuesWhenEnvironmentIsEmpty(): void
    {
        $config = ApplicationConfig::fromEnvironment([]);

        $this->assertSame('NomadRelay', $config->name);
        $this->assertSame(Environment::Production, $config->environment);
        $this->assertFalse($config->debug);
        $this->assertSame('America/Toronto', $config->timezone->getName());
        $this->assertSame('en', $config->locale);
    }

    /**
     * Ensures omitting APP_ENV cannot bypass the production
     * debug restriction.
     */
    public function testRejectsDebugModeWhenEnvironmentIsMissing(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'APP_DEBUG cannot be enabled when APP_ENV is production. '
            . 'Set APP_DEBUG=false to disable debug mode.'
        );

        ApplicationConfig::fromEnvironment([
            'APP_DEBUG' => 'true',
        ]);
    }

    /**
     * Ensures loading application configuration does not modify
     * the process-wide PHP timezone.
     */
    public function testTimezoneDoesNotModifyGlobalTimezone(): void
    {
        $originalTimezone = date_default_timezone_get();

        $timezone = $originalTimezone === 'Europe/Paris'
            ? 'America/Toronto'
            : 'Europe/Paris';

        try {
            ApplicationConfig::fromEnvironment([
                'APP_TIMEZONE' => $timezone,
            ]);

            $this->assertSame(
                $originalTimezone,
                date_default_timezone_get()
            );
        } finally {
            date_default_timezone_set($originalTimezone);
        }
    }

    /**
     * Ensures valid application names are normalized correctly.
     */
    #[DataProvider('validApplicationNames')]
    public function testAcceptsValidApplicationName(
        string $value,
        string $expected,
    ): void {
        $config = ApplicationConfig::fromEnvironment([
            'APP_NAME' => $value,
        ]);

        $this->assertSame($expected, $config->name);
    }

    /**
     * Ensures explicitly supplied application names cannot be blank.
     */
    #[DataProvider('invalidApplicationNames')]
    public function testRejectsInvalidApplicationName(string $value): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'APP_NAME must contain at least one non-whitespace character. '
            . 'Provide a valid application name or omit APP_NAME '
            . 'to use the default value.'
        );

        ApplicationConfig::fromEnvironment([
            'APP_NAME' => $value,
        ]);
    }

    /**
     * Ensures supported environment names are normalized
     * and converted into typed environment values.
     */
    #[DataProvider('validEnvironments')]
    public function testAcceptsValidEnvironment(
        string $value,
        Environment $expected,
    ): void {
        $config = ApplicationConfig::fromEnvironment([
            'APP_ENV' => $value,
        ]);

        $this->assertSame($expected, $config->environment);
    }

    /**
     * Ensures unsupported environments are rejected with
     * an explicit configuration exception.
     */
    #[DataProvider('invalidEnvironments')]
    public function testRejectsInvalidEnvironment(string $value): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'APP_ENV must be one of the following environments: '
            . 'local, development, testing, staging, production.'
        );

        ApplicationConfig::fromEnvironment([
            'APP_ENV' => $value,
        ]);
    }

    /**
     * Ensures supported debug values are normalized and converted
     * into strict boolean values outside production.
     */
    #[DataProvider('validDebugValues')]
    public function testAcceptsValidDebugValue(
        string $value,
        bool $expected,
    ): void {
        $config = ApplicationConfig::fromEnvironment([
            'APP_ENV' => 'testing',
            'APP_DEBUG' => $value,
        ]);

        $this->assertSame($expected, $config->debug);
    }

    /**
     * Ensures unsupported debug values are rejected instead
     * of being silently converted into boolean values.
     */
    #[DataProvider('invalidDebugValues')]
    public function testRejectsInvalidDebugValue(string $value): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'APP_DEBUG must be a valid boolean. '
            . 'Use true, false, 1, 0, yes, no, on or off.'
        );

        ApplicationConfig::fromEnvironment([
            'APP_DEBUG' => $value,
        ]);
    }

    /**
     * Ensures debug mode cannot be enabled in production,
     * regardless of the supported boolean representation.
     */
    #[DataProvider('unsafeProductionDebugValues')]
    public function testRejectsDebugModeInProduction(
        string $environment,
        string $debug,
    ): void {
        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'APP_DEBUG cannot be enabled when APP_ENV is production. '
            . 'Set APP_DEBUG=false to disable debug mode.'
        );

        ApplicationConfig::fromEnvironment([
            'APP_ENV' => $environment,
            'APP_DEBUG' => $debug,
        ]);
    }

    /**
     * Ensures debug mode remains available outside production.
     */
    #[DataProvider('nonProductionEnvironments')]
    public function testAllowsDebugModeOutsideProduction(
        Environment $environment,
    ): void {
        $config = ApplicationConfig::fromEnvironment([
            'APP_ENV' => $environment->value,
            'APP_DEBUG' => 'true',
        ]);

        $this->assertSame($environment, $config->environment);
        $this->assertTrue($config->debug);
    }

    /**
     * Ensures supported timezone identifiers are normalized
     * and converted into DateTimeZone instances.
     */
    #[DataProvider('validTimezones')]
    public function testAcceptsValidTimezone(
        string $value,
        string $expected,
    ): void {
        $config = ApplicationConfig::fromEnvironment([
            'APP_TIMEZONE' => $value,
        ]);

        $this->assertSame($expected, $config->timezone->getName());
    }

    /**
     * Ensures supported locale formats are normalized into
     * consistent language and optional region identifiers.
     */
    #[DataProvider('validLocales')]
    public function testAcceptsValidLocale(
        string $value,
        string $expected,
    ): void {
        $config = ApplicationConfig::fromEnvironment([
            'APP_LOCALE' => $value,
        ]);

        $this->assertSame($expected, $config->locale);
    }

    /**
     * Ensures malformed locale identifiers are rejected
     * with an explicit configuration exception.
     */
    #[DataProvider('invalidLocales')]
    public function testRejectsInvalidLocale(string $value): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'APP_LOCALE must contain a two-letter language code '
            . 'optionally followed by a two-letter region code. '
            . 'Use a locale such as en, fr, fr_CA or en-US.'
        );

        ApplicationConfig::fromEnvironment([
            'APP_LOCALE' => $value,
        ]);
    }

    /**
     * Provides malformed or unsupported locale identifiers.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidLocales(): iterable
    {
        yield 'empty string' => [''];

        yield 'whitespace only' => ['   '];

        yield 'tab only' => ["\t"];

        yield 'line break only' => ["\n"];

        yield 'single letter language' => ['f'];

        yield 'three-letter language' => ['fra'];

        yield 'full language name' => ['French'];

        yield 'numeric language' => ['12'];

        yield 'numeric value' => ['123'];

        yield 'alphanumeric language' => ['f1'];

        yield 'missing language' => ['_CA'];

        yield 'missing region' => ['fr_'];

        yield 'missing region with hyphen' => ['fr-'];

        yield 'single letter region' => ['fr_C'];

        yield 'three-letter region' => ['fr_CAN'];

        yield 'numeric region' => ['fr_12'];

        yield 'duplicate underscore' => ['fr__CA'];

        yield 'duplicate hyphen' => ['fr--CA'];

        yield 'mixed separators' => ['fr-_CA'];

        yield 'space separator' => ['fr CA'];

        yield 'internal whitespace' => ['fr_ CA'];

        yield 'unsupported separator' => ['fr/CA'];

        yield 'encoding suffix' => ['fr_CA.UTF-8'];

        yield 'locale modifier' => ['fr_CA@custom'];

        yield 'multiple regions' => ['fr_CA_US'];

        yield 'unsupported script subtag' => ['zh-Hant-TW'];

        yield 'non-ASCII language' => ['fé'];

        yield 'boolean literal' => ['false'];

        yield 'null literal' => ['null'];
    }

    /**
     * Provides valid language and regional locale identifiers
     * with their expected normalized representations.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function validLocales(): iterable
    {
        yield 'English language' => [
            'en',
            'en',
        ];

        yield 'French language' => [
            'fr',
            'fr',
        ];

        yield 'uppercase language' => [
            'FR',
            'fr',
        ];

        yield 'mixed case language' => [
            'Fr',
            'fr',
        ];

        yield 'Canadian French' => [
            'fr_CA',
            'fr_CA',
        ];

        yield 'Canadian English' => [
            'en_CA',
            'en_CA',
        ];

        yield 'American English' => [
            'en_US',
            'en_US',
        ];

        yield 'British English' => [
            'en_GB',
            'en_GB',
        ];

        yield 'European French' => [
            'fr_FR',
            'fr_FR',
        ];

        yield 'Brazilian Portuguese' => [
            'pt_BR',
            'pt_BR',
        ];

        yield 'German locale' => [
            'de_DE',
            'de_DE',
        ];

        yield 'Japanese locale' => [
            'ja_JP',
            'ja_JP',
        ];

        yield 'hyphen separator' => [
            'fr-CA',
            'fr_CA',
        ];

        yield 'lowercase region' => [
            'fr_ca',
            'fr_CA',
        ];

        yield 'uppercase language and lowercase region' => [
            'FR_ca',
            'fr_CA',
        ];

        yield 'mixed case regional locale' => [
            'Fr-cA',
            'fr_CA',
        ];

        yield 'surrounding whitespace' => [
            '  fr_CA  ',
            'fr_CA',
        ];

        yield 'surrounding tabs' => [
            "\tfr-CA\t",
            'fr_CA',
        ];

        yield 'surrounding line breaks' => [
            "\r\npt_BR\r\n",
            'pt_BR',
        ];
    }

    /**
     * Provides valid timezone identifiers and their expected names.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function validTimezones(): iterable
    {
        yield 'default Canadian timezone' => [
            'America/Toronto',
            'America/Toronto',
        ];

        yield 'western Canadian timezone' => [
            'America/Vancouver',
            'America/Vancouver',
        ];

        yield 'United States timezone' => [
            'America/New_York',
            'America/New_York',
        ];

        yield 'European timezone' => [
            'Europe/Paris',
            'Europe/Paris',
        ];

        yield 'Asian timezone' => [
            'Asia/Tokyo',
            'Asia/Tokyo',
        ];

        yield 'Australian timezone' => [
            'Australia/Sydney',
            'Australia/Sydney',
        ];

        yield 'African timezone' => [
            'Africa/Cairo',
            'Africa/Cairo',
        ];

        yield 'Pacific timezone' => [
            'Pacific/Auckland',
            'Pacific/Auckland',
        ];

        yield 'coordinated universal time' => [
            'UTC',
            'UTC',
        ];

        yield 'surrounding whitespace' => [
            '  Europe/Paris  ',
            'Europe/Paris',
        ];

        yield 'surrounding tabs' => [
            "\tAmerica/Toronto\t",
            'America/Toronto',
        ];

        yield 'surrounding line breaks' => [
            "\r\nUTC\r\n",
            'UTC',
        ];
    }

    /**
     * Provides environments where debug mode is permitted.
     *
     * @return iterable<string, array{Environment}>
     */
    public static function nonProductionEnvironments(): iterable
    {
        yield 'local' => [Environment::Local];

        yield 'development' => [Environment::Development];

        yield 'testing' => [Environment::Testing];

        yield 'staging' => [Environment::Staging];
    }

    /**
     * Ensures production accepts an explicitly disabled debug mode.
     */
    public function testAllowsDisabledDebugModeInProduction(): void
    {
        $config = ApplicationConfig::fromEnvironment([
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
        ]);

        $this->assertSame(Environment::Production, $config->environment);
        $this->assertFalse($config->debug);
    }

    /**
     * Ensures unsupported timezone identifiers are rejected
     * with an explicit configuration exception.
     */
    #[DataProvider('invalidTimezones')]
    public function testRejectsInvalidTimezone(string $value): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageIs(
            'APP_TIMEZONE must be a supported timezone identifier. '
            . 'Use a timezone such as America/Toronto, Europe/Paris or UTC.'
        );

        ApplicationConfig::fromEnvironment([
            'APP_TIMEZONE' => $value,
        ]);
    }

    /**
     * Provides invalid, ambiguous or unsupported timezone values.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidTimezones(): iterable
    {
        yield 'empty string' => [''];

        yield 'whitespace only' => ['   '];

        yield 'tab only' => ["\t"];

        yield 'line break only' => ["\n"];

        yield 'unknown timezone' => ['Invalid/Timezone'];

        yield 'unknown region' => ['Unknown/Toronto'];

        yield 'unknown city' => ['America/Unknown'];

        yield 'missing region' => ['Toronto'];

        yield 'lowercase identifier' => ['america/toronto'];

        yield 'uppercase identifier' => ['AMERICA/TORONTO'];

        yield 'incorrect separator' => ['America-Toronto'];

        yield 'internal whitespace' => ['America/New York'];

        yield 'positive UTC offset' => ['+05:00'];

        yield 'negative UTC offset' => ['-05:00'];

        yield 'UTC offset notation' => ['UTC+2'];

        yield 'eastern timezone abbreviation' => ['EST'];

        yield 'pacific timezone abbreviation' => ['PST'];

        yield 'numeric value' => ['123'];

        yield 'boolean literal' => ['false'];

        yield 'null literal' => ['null'];
    }

    /**
     * Provides production configurations that enable debug mode.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function unsafeProductionDebugValues(): iterable
    {
        yield 'boolean true' => ['production', 'true'];

        yield 'numeric true' => ['production', '1'];

        yield 'yes literal' => ['production', 'yes'];

        yield 'on literal' => ['production', 'on'];

        yield 'uppercase debug' => ['production', 'TRUE'];

        yield 'uppercase environment' => ['PRODUCTION', 'true'];

        yield 'mixed case' => ['Production', 'TrUe'];

        yield 'surrounding whitespace' => [' production ', ' true '];

        yield 'surrounding tabs' => ["\tproduction\t", "\ton\t"];
    }

    /**
     * Provides unsupported or ambiguous debug values.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidDebugValues(): iterable
    {
        yield 'empty string' => [''];

        yield 'whitespace only' => ['   '];

        yield 'tab only' => ["\t"];

        yield 'line break only' => ["\n"];

        yield 'unknown value' => ['unknown'];

        yield 'enabled literal' => ['enabled'];

        yield 'disabled literal' => ['disabled'];

        yield 'numeric two' => ['2'];

        yield 'negative number' => ['-1'];

        yield 'decimal number' => ['1.0'];

        yield 'leading zero' => ['01'];

        yield 'null literal' => ['null'];

        yield 'undefined literal' => ['undefined'];

        yield 'internal whitespace' => ['tr ue'];

        yield 'abbreviated true' => ['t'];

        yield 'abbreviated false' => ['f'];

        yield 'localized yes' => ['oui'];

        yield 'localized no' => ['non'];
    }

    /**
     * Provides supported boolean representations and their
     * expected debug states.
     *
     * @return iterable<string, array{string, bool}>
     */
    public static function validDebugValues(): iterable
    {
        yield 'true literal' => ['true', true];

        yield 'false literal' => ['false', false];

        yield 'numeric true' => ['1', true];

        yield 'numeric false' => ['0', false];

        yield 'yes literal' => ['yes', true];

        yield 'no literal' => ['no', false];

        yield 'on literal' => ['on', true];

        yield 'off literal' => ['off', false];

        yield 'uppercase true' => ['TRUE', true];

        yield 'uppercase false' => ['FALSE', false];

        yield 'mixed case true' => ['TrUe', true];

        yield 'mixed case false' => ['FaLsE', false];

        yield 'surrounding whitespace' => ['  true  ', true];

        yield 'surrounding tabs' => ["\tfalse\t", false];

        yield 'uppercase enabled switch' => ['ON', true];

        yield 'uppercase disabled switch' => ['OFF', false];

        yield 'surrounding line breaks' => ["\r\nyes\r\n", true];
    }

    /**
     * Provides unsupported application environment names.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidEnvironments(): iterable
    {
        yield 'empty string' => [''];

        yield 'whitespace only' => ['   '];

        yield 'tab only' => ["\t"];

        yield 'unknown environment' => ['unknown'];

        yield 'production abbreviation' => ['prod'];

        yield 'development abbreviation' => ['dev'];

        yield 'testing abbreviation' => ['test'];

        yield 'numeric value' => ['123'];

        yield 'boolean string' => ['true'];

        yield 'internal whitespace' => ['pro duction'];

        yield 'unsupported custom environment' => ['sandbox'];
    }

    /**
     * Provides supported environment names and their expected cases.
     *
     * @return iterable<string, array{string, Environment}>
     */
    public static function validEnvironments(): iterable
    {
        yield 'local' => [
            'local',
            Environment::Local,
        ];

        yield 'development' => [
            'development',
            Environment::Development,
        ];

        yield 'testing' => [
            'testing',
            Environment::Testing,
        ];

        yield 'staging' => [
            'staging',
            Environment::Staging,
        ];

        yield 'production' => [
            'production',
            Environment::Production,
        ];

        yield 'uppercase' => [
            'PRODUCTION',
            Environment::Production,
        ];

        yield 'mixed case' => [
            'DeVeLoPmEnT',
            Environment::Development,
        ];

        yield 'surrounding whitespace' => [
            '  staging  ',
            Environment::Staging,
        ];

        yield 'mixed case and whitespace' => [
            '  Development  ',
            Environment::Development,
        ];

        yield 'surrounding tabs' => [
            "\ttesting\t",
            Environment::Testing,
        ];
    }

    /**
     * Provides valid application names and their expected values.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function validApplicationNames(): iterable
    {
        yield 'simple name' => [
            'NomadeHome',
            'NomadeHome',
        ];

        yield 'leading whitespace' => [
            '  NomadeHome',
            'NomadeHome',
        ];

        yield 'trailing whitespace' => [
            'NomadeHome  ',
            'NomadeHome',
        ];

        yield 'surrounding whitespace' => [
            '  Nomade Home  ',
            'Nomade Home',
        ];

        yield 'preserve internal spaces' => [
            'Mon Tableau de Bord',
            'Mon Tableau de Bord',
        ];

        yield 'preserve consecutive internal spaces' => [
            'Nomade  Home',
            'Nomade  Home',
        ];

        yield 'accented characters' => [
            'Maison Québec',
            'Maison Québec',
        ];

        yield 'numeric characters' => [
            'Dashboard 2027',
            'Dashboard 2027',
        ];

        yield 'zero as a valid string' => [
            '0',
            '0',
        ];

        yield 'surrounding tabs' => [
            "\tNomadeHome\t",
            'NomadeHome',
        ];

        yield 'surrounding line breaks' => [
            "\r\nNomadeHome\r\n",
            'NomadeHome',
        ];
    }

    /**
     * Provides application names containing no meaningful characters.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidApplicationNames(): iterable
    {
        yield 'empty string' => [''];

        yield 'single space' => [' '];

        yield 'multiple spaces' => ['     '];

        yield 'tab character' => ["\t"];

        yield 'line break' => ["\n"];

        yield 'Windows line break' => ["\r\n"];

        yield 'mixed whitespace' => [" \t\r\n "];
    }
}
