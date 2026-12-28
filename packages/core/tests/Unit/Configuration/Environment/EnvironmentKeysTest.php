<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use DateTimeImmutable;
use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Verifies the registration and classification of environment
 * variable names supported by NomadRelay applications.
 *
 * Built-in configuration keys must remain available regardless
 * of additional application-specific registrations.
 */
final class EnvironmentKeysTest extends TestCase
{
    /**
     * Ensure the default configuration exposes exactly the
     * built-in environment variables supported by the Core.
     */
    public function testProvidesDefaultBuiltInKeys(): void
    {
        $keys = new EnvironmentKeys();

        $this->assertSame(
            [
                'APP_NAME',
                'APP_ENV',
                'APP_DEBUG',
                'APP_TIMEZONE',
                'APP_LOCALE',
            ],
            $keys->builtIn()
        );
    }

    /**
     * Ensure no application-specific environment variables
     * are registered by default.
     */
    public function testProvidesEmptyCustomKeyCollectionsByDefault(): void
    {
        $keys = new EnvironmentKeys();

        $this->assertSame([], $keys->required());
        $this->assertSame([], $keys->optional());
    }

    /**
     * Ensure the exception identifies the position of an invalid
     * optional variable among valid registrations.
     */
    public function testReportsInvalidOptionalEnvironmentKeyIndex(): void
    {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid optional environment variable name at index 1. '
            . 'Expected an uppercase letter followed by uppercase letters, digits or underscores.'
        );

        new EnvironmentKeys(
            optional: [
                'DASHBOARD_TITLE',
                'invalid-key',
                'CLOCK_FORMAT',
            ],
        );
    }

    /**
     * Ensure registration stops at the first invalid variable
     * instead of reporting a later configuration error.
     */
    public function testReportsFirstInvalidEnvironmentKey(): void
    {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid required environment variable name at index 1. '
            . 'Expected an uppercase letter followed by uppercase letters, digits or underscores.'
        );

        new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'first-invalid',
                'second-invalid',
            ],
            optional: [
                'third-invalid',
            ],
        );
    }

    /**
     * Ensure the exception identifies the position of a non-string
     * value among valid environment variable names.
     */
    public function testReportsInvalidEnvironmentKeyTypeIndex(): void
    {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid required environment variable at index 2. '
            . 'Expected a string.'
        );

        new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
                false,
                'DATABASE_URL',
            ],
        );
    }

    /**
     * Ensure built-in keys are always recognized and remain
     * independent from custom registration categories.
     */
    #[DataProvider('builtInEnvironmentKeys')]
    public function testRecognizesBuiltInEnvironmentKeys(
        string $name,
    ): void {
        $keys = new EnvironmentKeys();

        $this->assertTrue($keys->isBuiltIn($name));
        $this->assertTrue($keys->isAllowed($name));
        $this->assertFalse($keys->isRequired($name));
        $this->assertFalse($keys->isOptional($name));
    }

    /**
     * Ensure application-specific registrations cannot
     * remove built-in environment variables.
     */
    #[DataProvider('builtInEnvironmentKeys')]
    public function testPreservesBuiltInKeysWithCustomRegistrations(
        string $name,
    ): void {
        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
            optional: ['DASHBOARD_TITLE'],
        );

        $this->assertTrue($keys->isBuiltIn($name));
        $this->assertTrue($keys->isAllowed($name));
    }

    /**
     * Ensure explicitly required environment variables
     * are registered in the correct category.
     */
    #[DataProvider('customEnvironmentKeys')]
    public function testRegistersRequiredEnvironmentKeys(
        string $name,
    ): void {
        $keys = new EnvironmentKeys(
            required: [$name],
        );

        $this->assertTrue($keys->isRequired($name));
        $this->assertTrue($keys->isAllowed($name));
        $this->assertFalse($keys->isBuiltIn($name));
        $this->assertFalse($keys->isOptional($name));
        $this->assertSame([$name], $keys->required());
    }

    /**
     * Ensure explicitly optional environment variables
     * are registered in the correct category.
     */
    #[DataProvider('customEnvironmentKeys')]
    public function testRegistersOptionalEnvironmentKeys(
        string $name,
    ): void {
        $keys = new EnvironmentKeys(
            optional: [$name],
        );

        $this->assertTrue($keys->isOptional($name));
        $this->assertTrue($keys->isAllowed($name));
        $this->assertFalse($keys->isBuiltIn($name));
        $this->assertFalse($keys->isRequired($name));
        $this->assertSame([$name], $keys->optional());
    }

    /**
     * Ensure unregistered environment variables are not
     * implicitly accepted by the default configuration.
     */
    #[DataProvider('unregisteredEnvironmentKeys')]
    public function testDoesNotAllowUnregisteredEnvironmentKeys(
        string $name,
    ): void {
        $keys = new EnvironmentKeys();

        $this->assertFalse($keys->isAllowed($name));
        $this->assertFalse($keys->isBuiltIn($name));
        $this->assertFalse($keys->isRequired($name));
        $this->assertFalse($keys->isOptional($name));
    }

    /**
     * Ensure required and optional variables can coexist
     * without affecting their respective classifications.
     */
    public function testRegistersMultipleEnvironmentKeyCategories(): void
    {
        $keys = new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
            ],
            optional: [
                'DASHBOARD_TITLE',
                'CLOCK_FORMAT',
            ],
        );

        $this->assertSame(
            [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
            ],
            $keys->required()
        );

        $this->assertSame(
            [
                'DASHBOARD_TITLE',
                'CLOCK_FORMAT',
            ],
            $keys->optional()
        );

        $this->assertTrue($keys->isAllowed('APP_NAME'));
        $this->assertTrue($keys->isAllowed('WEATHER_API_KEY'));
        $this->assertTrue($keys->isAllowed('CLOCK_FORMAT'));
        $this->assertFalse($keys->isAllowed('UNKNOWN_VARIABLE'));
    }

    /**
     * Ensure all registered environment variables are returned
     * in deterministic registration order.
     */
    public function testReturnsAllEnvironmentKeys(): void
    {
        $keys = new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
            ],
            optional: [
                'DASHBOARD_TITLE',
                'CLOCK_FORMAT',
            ],
        );

        $this->assertSame(
            [
                'APP_NAME',
                'APP_ENV',
                'APP_DEBUG',
                'APP_TIMEZONE',
                'APP_LOCALE',
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
                'DASHBOARD_TITLE',
                'CLOCK_FORMAT',
            ],
            $keys->all()
        );
    }

    /**
     * Ensure the default collection contains only built-in keys.
     */
    public function testDefaultCollectionContainsOnlyBuiltInKeys(): void
    {
        $keys = new EnvironmentKeys();

        $this->assertSame(
            $keys->builtIn(),
            $keys->all()
        );
    }

    /**
     * Ensure the exception identifies the position of an invalid
     * required variable among valid registrations.
     */
    public function testReportsInvalidRequiredEnvironmentKeyIndex(): void
    {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid required environment variable name at index 2. '
            . 'Expected an uppercase letter followed by uppercase letters, digits or underscores.'
        );

        new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
                'invalid key',
                'DATABASE_URL',
            ],
        );
    }


    /**
     * Ensure registrations remain isolated between immutable
     * environment key collections.
     */
    public function testKeepsRegistrationsIsolatedBetweenInstances(): void
    {
        $first = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
        );

        $second = new EnvironmentKeys(
            optional: ['OPENAI_API_KEY'],
        );

        $this->assertTrue($first->isAllowed('WEATHER_API_KEY'));
        $this->assertFalse($first->isAllowed('OPENAI_API_KEY'));

        $this->assertTrue($second->isAllowed('OPENAI_API_KEY'));
        $this->assertFalse($second->isAllowed('WEATHER_API_KEY'));
    }

    /**
     * Ensure duplicate registrations are removed independently
     * from both application-specific categories.
     */
    public function testDeduplicatesBothEnvironmentKeyCategories(): void
    {
        $keys = new EnvironmentKeys(
            required: [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
                'WEATHER_API_KEY',
            ],
            optional: [
                'CLOCK_FORMAT',
                'DASHBOARD_TITLE',
                'CLOCK_FORMAT',
            ],
        );

        $this->assertSame(
            [
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
            ],
            $keys->required()
        );

        $this->assertSame(
            [
                'CLOCK_FORMAT',
                'DASHBOARD_TITLE',
            ],
            $keys->optional()
        );

        $this->assertSame(
            [
                'APP_NAME',
                'APP_ENV',
                'APP_DEBUG',
                'APP_TIMEZONE',
                'APP_LOCALE',
                'WEATHER_API_KEY',
                'OPENAI_API_KEY',
                'CLOCK_FORMAT',
                'DASHBOARD_TITLE',
            ],
            $keys->all()
        );
    }

    /**
     * Ensure distinct variable names sharing a common prefix
     * are not incorrectly treated as duplicates.
     */
    public function testPreservesDistinctEnvironmentKeysWithCommonPrefixes(): void
    {
        $keys = new EnvironmentKeys(
            required: [
                'API_KEY',
                'API_KEY_V2',
                'API_KEY_V3',
            ],
            optional: [
                'API_KEY_BACKUP',
                'API_KEY_EXPIRATION',
            ],
        );

        $this->assertSame(
            [
                'API_KEY',
                'API_KEY_V2',
                'API_KEY_V3',
            ],
            $keys->required()
        );

        $this->assertSame(
            [
                'API_KEY_BACKUP',
                'API_KEY_EXPIRATION',
            ],
            $keys->optional()
        );
    }

    /**
     * Ensure registered environment names are case-sensitive.
     */
    #[DataProvider('caseSensitiveEnvironmentKeys')]
    public function testEnvironmentKeyLookupIsCaseSensitive(
        string $name,
    ): void {
        $keys = new EnvironmentKeys(
            required: ['WEATHER_API_KEY'],
            optional: ['DASHBOARD_TITLE'],
        );

        $this->assertFalse($keys->isAllowed($name));
    }

    /**
     * Ensure invalid required environment variable names are
     * rejected during registration.
     */
    #[DataProvider('invalidEnvironmentKeyNames')]
    public function testRejectsInvalidRequiredEnvironmentKey(
        string $name,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid required environment variable name at index 0. '
            . 'Expected an uppercase letter followed by uppercase letters, digits or underscores.'
        );

        new EnvironmentKeys(
            required: [$name],
        );
    }

    /**
     * Ensure invalid optional environment variable names are
     * rejected during registration.
     */
    #[DataProvider('invalidEnvironmentKeyNames')]
    public function testRejectsInvalidOptionalEnvironmentKey(
        string $name,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid optional environment variable name at index 0. '
            . 'Expected an uppercase letter followed by uppercase letters, digits or underscores.'
        );

        new EnvironmentKeys(
            optional: [$name],
        );
    }

    /**
     * Ensure required environment registrations contain only
     * string variable names.
     */
    #[DataProvider('invalidEnvironmentKeyTypes')]
    public function testRejectsInvalidRequiredEnvironmentKeyType(
        mixed $value,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid required environment variable at index 0. '
            . 'Expected a string.'
        );

        new EnvironmentKeys(
            required: [$value],
        );
    }

    /**
     * Ensure optional environment registrations contain only
     * string variable names.
     */
    #[DataProvider('invalidEnvironmentKeyTypes')]
    public function testRejectsInvalidOptionalEnvironmentKeyType(
        mixed $value,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Invalid optional environment variable at index 0. '
            . 'Expected a string.'
        );

        new EnvironmentKeys(
            optional: [$value],
        );
    }

    /**
     * Ensure required registrations use a sequential list
     * with zero-based integer indexes.
     *
     * @param array<array-key, mixed> $names
     */
    #[DataProvider('invalidEnvironmentKeyLists')]
    public function testRejectsInvalidRequiredEnvironmentKeyList(
        array $names,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable names must be provided as a list.'
        );

        new EnvironmentKeys(
            required: $names,
        );
    }

    /**
     * Ensure optional registrations use a sequential list
     * with zero-based integer indexes.
     *
     * @param array<array-key, mixed> $names
     */
    #[DataProvider('invalidEnvironmentKeyLists')]
    public function testRejectsInvalidOptionalEnvironmentKeyList(
        array $names,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Optional environment variable names must be provided as a list.'
        );

        new EnvironmentKeys(
            optional: $names,
        );
    }

    /**
     * Ensure collection structure is validated before inspecting
     * individual environment variable declarations.
     */
    public function testValidatesListStructureBeforeVariableNames(): void
    {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            'Required environment variable names must be provided as a list.'
        );

        new EnvironmentKeys(
            required: [
                'INVALID' => null,
                'ANOTHER_INVALID' => false,
            ],
        );
    }

    /**
     * Ensure duplicate required environment variable names are
     * removed while preserving their first registration order.
     *
     * @param list<string> $names
     * @param list<string> $expected
     */
    #[DataProvider('duplicateEnvironmentKeys')]
    public function testDeduplicatesRequiredEnvironmentKeys(
        array $names,
        array $expected,
    ): void {
        $keys = new EnvironmentKeys(
            required: $names,
        );

        $this->assertSame($expected, $keys->required());

        $this->assertSame(
            [...$keys->builtIn(), ...$expected],
            $keys->all()
        );
    }

    /**
     * Ensure duplicate optional environment variable names are
     * removed while preserving their first registration order.
     *
     * @param list<string> $names
     * @param list<string> $expected
     */
    #[DataProvider('duplicateEnvironmentKeys')]
    public function testDeduplicatesOptionalEnvironmentKeys(
        array $names,
        array $expected,
    ): void {
        $keys = new EnvironmentKeys(
            optional: $names,
        );

        $this->assertSame($expected, $keys->optional());

        $this->assertSame(
            [...$keys->builtIn(), ...$expected],
            $keys->all()
        );
    }

    /**
     * Ensure built-in environment variables cannot be registered
     * as application-specific required variables.
     */
    #[DataProvider('builtInEnvironmentKeys')]
    public function testRejectsBuiltInKeyAsRequired(
        string $name,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Built-in environment variable "%s" cannot be registered as required.',
                $name
            )
        );

        new EnvironmentKeys(
            required: [$name],
        );
    }

    /**
     * Ensure built-in environment variables cannot be registered
     * as application-specific optional variables.
     */
    #[DataProvider('builtInEnvironmentKeys')]
    public function testRejectsBuiltInKeyAsOptional(
        string $name,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Built-in environment variable "%s" cannot be registered as optional.',
                $name
            )
        );

        new EnvironmentKeys(
            optional: [$name],
        );
    }

    /**
     * Ensure an environment variable cannot simultaneously
     * belong to the required and optional categories.
     *
     * @param list<string> $required
     * @param list<string> $optional
     */
    #[DataProvider('conflictingEnvironmentKeys')]
    public function testRejectsConflictingEnvironmentKeys(
        array $required,
        array $optional,
        string $conflictingName,
    ): void {
        $this->expectException(InvalidEnvironmentKeyException::class);

        $this->expectExceptionMessageIs(
            sprintf(
                'Environment variable "%s" cannot be both required and optional.',
                $conflictingName
            )
        );

        new EnvironmentKeys(
            required: $required,
            optional: $optional,
        );
    }

    /**
     * Provide environment variables permanently supported
     * by the NomadRelay Core.
     *
     * @return iterable<string, array{string}>
     */
    public static function builtInEnvironmentKeys(): iterable
    {
        yield 'application name' => ['APP_NAME'];

        yield 'application environment' => ['APP_ENV'];

        yield 'application debug' => ['APP_DEBUG'];

        yield 'application timezone' => ['APP_TIMEZONE'];

        yield 'application locale' => ['APP_LOCALE'];
    }

    /**
     * Provide valid application-specific environment names.
     *
     * @return iterable<string, array{string}>
     */
    public static function customEnvironmentKeys(): iterable
    {
        yield 'weather API key' => ['WEATHER_API_KEY'];

        yield 'OpenAI API key' => ['OPENAI_API_KEY'];

        yield 'dashboard title' => ['DASHBOARD_TITLE'];

        yield 'clock format' => ['CLOCK_FORMAT'];

        yield 'database host' => ['DB_HOST'];

        yield 'database port' => ['DB_PORT'];

        yield 'database password' => ['DB_PASSWORD'];

        yield 'mail server' => ['MAIL_HOST'];

        yield 'application secret' => ['APP_SECRET'];

        yield 'custom module setting' => ['MODULE_WEATHER_ENABLED'];

        yield 'single uppercase character' => ['A'];

        yield 'name containing digits' => ['API_V2_KEY'];

        yield 'name ending with a digit' => ['SENSOR_1'];

        yield 'name containing multiple digits' => ['HTTP_8080_PORT'];

        yield 'name containing consecutive underscores' => [
            'MODULE__SETTING',
        ];
    }

    /**
     * Provide unregistered application and operating system
     * environment variable names.
     *
     * @return iterable<string, array{string}>
     */
    public static function unregisteredEnvironmentKeys(): iterable
    {
        yield 'unknown variable' => ['UNKNOWN_VARIABLE'];

        yield 'misspelled application name' => ['APP_NMAE'];

        yield 'misspelled application debug' => ['APP_DEGUB'];

        yield 'unregistered API key' => ['WEATHER_API_KEY'];

        yield 'unregistered application secret' => ['APP_SECRET'];

        yield 'system executable search path' => ['PATH'];

        yield 'system home directory' => ['HOME'];

        yield 'Windows username' => ['USERNAME'];

        yield 'Windows user profile' => ['USERPROFILE'];

        yield 'temporary directory' => ['TEMP'];

        yield 'system shell' => ['SHELL'];

        yield 'system password' => ['PASSWORD'];
    }

    /**
     * Provide alternative casing for otherwise registered
     * environment variable names.
     *
     * @return iterable<string, array{string}>
     */
    public static function caseSensitiveEnvironmentKeys(): iterable
    {
        yield 'lowercase application name' => ['app_name'];

        yield 'mixed case application name' => ['App_Name'];

        yield 'lowercase environment' => ['app_env'];

        yield 'mixed case debug' => ['APP_Debug'];

        yield 'lowercase required key' => ['weather_api_key'];

        yield 'mixed case required key' => ['Weather_Api_Key'];

        yield 'lowercase optional key' => ['dashboard_title'];

        yield 'mixed case optional key' => ['Dashboard_Title'];
    }

    /**
     * Provide invalid environment variable names that violate
     * the NomadRelay environment naming convention.
     *
     * Variable names must begin with an uppercase ASCII letter
     * and contain only uppercase ASCII letters, digits and underscores.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidEnvironmentKeyNames(): iterable
    {
        // Empty names and whitespace.

        yield 'empty string' => [''];

        yield 'single space' => [' '];

        yield 'multiple spaces' => ['   '];

        yield 'tab only' => ["\t"];

        yield 'line break only' => ["\n"];

        yield 'Windows line break only' => ["\r\n"];

        yield 'leading whitespace' => [' API_KEY'];

        yield 'trailing whitespace' => ['API_KEY '];

        yield 'surrounding whitespace' => [' API_KEY '];

        yield 'internal whitespace' => ['API KEY'];

        yield 'leading tab' => ["\tAPI_KEY"];

        yield 'trailing tab' => ["API_KEY\t"];

        yield 'internal tab' => ["API\tKEY"];

        yield 'trailing Unix line break' => ["API_KEY\n"];

        yield 'trailing Windows line break' => ["API_KEY\r\n"];

        yield 'internal line break' => ["API\nKEY"];

        // Invalid casing.

        yield 'lowercase name' => ['api_key'];

        yield 'mixed case name' => ['Api_Key'];

        yield 'lowercase first character' => ['aPI_KEY'];

        yield 'lowercase last character' => ['API_KEy'];

        yield 'camel case' => ['weatherApiKey'];

        yield 'Pascal case' => ['WeatherApiKey'];

        // Invalid first character.

        yield 'numeric name' => ['123'];

        yield 'zero as name' => ['0'];

        yield 'leading digit' => ['1API_KEY'];

        yield 'leading multiple digits' => ['123API_KEY'];

        yield 'leading underscore' => ['_API_KEY'];

        yield 'multiple leading underscores' => ['__API_KEY'];

        yield 'underscore only' => ['_'];

        // Unsupported punctuation.

        yield 'hyphen separator' => ['API-KEY'];

        yield 'dot separator' => ['API.KEY'];

        yield 'colon separator' => ['API:KEY'];

        yield 'semicolon separator' => ['API;KEY'];

        yield 'forward slash' => ['API/KEY'];

        yield 'backslash' => ['API\\KEY'];

        yield 'equals sign' => ['API=KEY'];

        yield 'dollar sign' => ['$API_KEY'];

        yield 'hash character' => ['API#KEY'];

        yield 'at character' => ['API@KEY'];

        yield 'exclamation mark' => ['API_KEY!'];

        yield 'asterisk' => ['API*KEY'];

        yield 'double quotes' => ['"API_KEY"'];

        yield 'single quotes' => ["'API_KEY'"];

        yield 'square brackets' => ['API[KEY]'];

        yield 'curly brackets' => ['API{KEY}'];

        yield 'parentheses' => ['API(KEY)'];

        // Non-ASCII characters.

        yield 'accented uppercase character' => ['CLÉ_API'];

        yield 'accented lowercase character' => ['clé_api'];

        yield 'Chinese characters' => ['天气_API'];

        yield 'emoji character' => ['API_🔑'];

        yield 'non-breaking space' => ["API\u{00A0}KEY"];

        // Control characters.

        yield 'leading null byte' => ["\0API_KEY"];

        yield 'internal null byte' => ["API\0KEY"];

        yield 'trailing null byte' => ["API_KEY\0"];

        yield 'carriage return' => ["API\rKEY"];

        // Accidental configuration assignments.

        yield 'complete environment assignment' => [
            'APP_NAME=NomadeHome',
        ];

        yield 'quoted environment assignment' => [
            'APP_NAME="NomadeHome"',
        ];

        yield 'environment variable interpolation' => [
            '${API_KEY}',
        ];
    }

    /**
     * Provide non-string values that must never be accepted
     * as environment variable names.
     *
     * @return iterable<string, array{mixed}>
     */
    public static function invalidEnvironmentKeyTypes(): iterable
    {
        yield 'null value' => [null];

        yield 'boolean true' => [true];

        yield 'boolean false' => [false];

        yield 'integer zero' => [0];

        yield 'positive integer' => [123];

        yield 'negative integer' => [-123];

        yield 'positive float' => [3.14];

        yield 'negative float' => [-3.14];

        yield 'empty array' => [[]];

        yield 'nested list' => [
            ['WEATHER_API_KEY'],
        ];

        yield 'associative array' => [
            ['name' => 'WEATHER_API_KEY'],
        ];

        yield 'nested associative array' => [
            [
                'configuration' => [
                    'name' => 'WEATHER_API_KEY',
                ],
            ],
        ];

        yield 'standard object' => [
            new stdClass(),
        ];

        yield 'immutable date object' => [
            new DateTimeImmutable('2026-01-01'),
        ];
    }

    /**
     * Provide arrays that do not represent sequential,
     * zero-based lists of environment variable names.
     *
     * @return iterable<string, array{array<array-key, mixed>}>
     */
    public static function invalidEnvironmentKeyLists(): iterable
    {
        yield 'associative string key' => [
            [
                'weather' => 'WEATHER_API_KEY',
            ],
        ];

        yield 'multiple associative keys' => [
            [
                'weather' => 'WEATHER_API_KEY',
                'openai' => 'OPENAI_API_KEY',
            ],
        ];

        yield 'environment variable used as array key' => [
            [
                'WEATHER_API_KEY' => 'WEATHER_API_KEY',
            ],
        ];

        yield 'registration with boolean flag' => [
            [
                'WEATHER_API_KEY' => true,
            ],
        ];

        yield 'registration with null value' => [
            [
                'WEATHER_API_KEY' => null,
            ],
        ];

        yield 'one-based index' => [
            [
                1 => 'WEATHER_API_KEY',
            ],
        ];

        yield 'negative index' => [
            [
                -1 => 'WEATHER_API_KEY',
            ],
        ];

        yield 'large starting index' => [
            [
                100 => 'WEATHER_API_KEY',
            ],
        ];

        yield 'missing intermediate index' => [
            [
                0 => 'WEATHER_API_KEY',
                2 => 'OPENAI_API_KEY',
            ],
        ];

        yield 'non-sequential indexes' => [
            [
                0 => 'WEATHER_API_KEY',
                5 => 'OPENAI_API_KEY',
                10 => 'DATABASE_URL',
            ],
        ];

        yield 'reversed indexes' => [
            [
                1 => 'WEATHER_API_KEY',
                0 => 'OPENAI_API_KEY',
            ],
        ];

        yield 'mixed numeric and associative indexes' => [
            [
                0 => 'WEATHER_API_KEY',
                'openai' => 'OPENAI_API_KEY',
            ],
        ];

        yield 'associative index between numeric indexes' => [
            [
                0 => 'WEATHER_API_KEY',
                'custom' => 'CUSTOM_KEY',
                1 => 'OPENAI_API_KEY',
            ],
        ];

        yield 'numeric string with leading zero' => [
            [
                '01' => 'WEATHER_API_KEY',
            ],
        ];
    }

    /**
     * Provide duplicate registrations and their expected
     * unique, sequentially indexed variable names.
     *
     * @return iterable<string, array{list<string>, list<string>}>
     */
    public static function duplicateEnvironmentKeys(): iterable
    {
        yield 'two identical keys' => [
            ['API_KEY', 'API_KEY'],
            ['API_KEY'],
        ];

        yield 'three identical keys' => [
            ['API_KEY', 'API_KEY', 'API_KEY'],
            ['API_KEY'],
        ];

        yield 'duplicate at the beginning' => [
            ['API_KEY', 'API_KEY', 'DB_HOST'],
            ['API_KEY', 'DB_HOST'],
        ];

        yield 'duplicate in the middle' => [
            ['API_KEY', 'DB_HOST', 'DB_HOST', 'DB_PORT'],
            ['API_KEY', 'DB_HOST', 'DB_PORT'],
        ];

        yield 'duplicate at the end' => [
            ['API_KEY', 'DB_HOST', 'DB_HOST'],
            ['API_KEY', 'DB_HOST'],
        ];

        yield 'non-consecutive duplicate' => [
            ['API_KEY', 'DB_HOST', 'API_KEY'],
            ['API_KEY', 'DB_HOST'],
        ];

        yield 'multiple non-consecutive duplicates' => [
            [
                'API_KEY',
                'DB_HOST',
                'DB_PORT',
                'API_KEY',
                'DB_HOST',
            ],
            [
                'API_KEY',
                'DB_HOST',
                'DB_PORT',
            ],
        ];

        yield 'preserve non-alphabetical registration order' => [
            [
                'ZEBRA',
                'ALPHA',
                'BETA',
                'ZEBRA',
                'ALPHA',
            ],
            [
                'ZEBRA',
                'ALPHA',
                'BETA',
            ],
        ];

        yield 'single character duplicates' => [
            ['A', 'B', 'A', 'C', 'B'],
            ['A', 'B', 'C'],
        ];

        yield 'duplicate keys containing digits' => [
            ['API_V1', 'API_V2', 'API_V1'],
            ['API_V1', 'API_V2'],
        ];

        yield 'duplicate keys containing consecutive underscores' => [
            ['MODULE__KEY', 'MODULE__KEY', 'MODULE_KEY'],
            ['MODULE__KEY', 'MODULE_KEY'],
        ];

        yield 'repeated groups of variables' => [
            [
                'DB_HOST',
                'DB_PORT',
                'DB_NAME',
                'DB_HOST',
                'DB_PORT',
                'DB_NAME',
            ],
            [
                'DB_HOST',
                'DB_PORT',
                'DB_NAME',
            ],
        ];
    }

    /**
     * Provide conflicting required and optional registrations.
     *
     * When multiple conflicts exist, the first conflicting key
     * in required registration order must be reported.
     *
     * @return iterable<string, array{
     *     list<string>,
     *     list<string>,
     *     string
     * }>
     */
    public static function conflictingEnvironmentKeys(): iterable
    {
        yield 'single conflict' => [
            ['API_KEY'],
            ['API_KEY'],
            'API_KEY',
        ];

        yield 'conflict at the beginning' => [
            ['API_KEY', 'DB_HOST'],
            ['API_KEY', 'CLOCK_FORMAT'],
            'API_KEY',
        ];

        yield 'conflict at the end' => [
            ['DB_HOST', 'API_KEY'],
            ['CLOCK_FORMAT', 'API_KEY'],
            'API_KEY',
        ];

        yield 'conflict in the middle' => [
            ['DB_HOST', 'API_KEY', 'DB_PORT'],
            ['CLOCK_FORMAT', 'API_KEY', 'DASHBOARD_TITLE'],
            'API_KEY',
        ];

        yield 'conflict with duplicate required keys' => [
            ['API_KEY', 'API_KEY'],
            ['API_KEY'],
            'API_KEY',
        ];

        yield 'conflict with duplicate optional keys' => [
            ['API_KEY'],
            ['API_KEY', 'API_KEY'],
            'API_KEY',
        ];

        yield 'conflict with duplicates in both categories' => [
            ['API_KEY', 'API_KEY'],
            ['API_KEY', 'API_KEY'],
            'API_KEY',
        ];

        yield 'multiple conflicts' => [
            ['WEATHER_API_KEY', 'OPENAI_API_KEY'],
            ['WEATHER_API_KEY', 'OPENAI_API_KEY'],
            'WEATHER_API_KEY',
        ];

        yield 'multiple conflicts in reversed order' => [
            ['WEATHER_API_KEY', 'OPENAI_API_KEY'],
            ['OPENAI_API_KEY', 'WEATHER_API_KEY'],
            'WEATHER_API_KEY',
        ];

        yield 'conflict with numeric suffix' => [
            ['SENSOR_1', 'SENSOR_2'],
            ['SENSOR_2', 'SENSOR_3'],
            'SENSOR_2',
        ];

        yield 'conflict with similar variable names' => [
            ['API_KEY', 'API_KEY_V2'],
            ['API_KEY_V3', 'API_KEY_V2'],
            'API_KEY_V2',
        ];

        yield 'single character conflict' => [
            ['A', 'B'],
            ['C', 'B'],
            'B',
        ];
    }
}
