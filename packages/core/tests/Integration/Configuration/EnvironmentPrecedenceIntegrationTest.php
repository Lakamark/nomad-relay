<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Configuration;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\Environment;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use NomadRelay\Tests\Unit\Configuration\Environment\EnvironmentLoaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verify which errors belong to individual files and which depend on final settings.
 */
final class EnvironmentPrecedenceIntegrationTest extends EnvironmentLoaderTestCase
{
    /**
     * Valid replacement, invalid value and exact diagnostic for each built-in key.
     *
     * @var array<string, array{string, string, string}>
     */
    private const array SETTINGS = [
        'APP_NAME' => [
            'Home',
            '',
            'APP_NAME must contain at least one non-whitespace character. '
                . 'Provide a valid application name or omit APP_NAME to use the default value.',
        ],
        'APP_ENV' => [
            'testing',
            'unknown',
            'APP_ENV must be one of the following environments: local, development, testing, staging, production.',
        ],
        'APP_DEBUG' => [
            '0',
            'sometimes',
            'APP_DEBUG must be a valid boolean. Use true, false, 1, 0, yes, no, on or off.',
        ],
        'APP_TIMEZONE' => [
            'UTC',
            'Invalid/Zone',
            'APP_TIMEZONE must be a supported timezone identifier. '
                . 'Use a timezone such as America/Toronto, Europe/Paris or UTC.',
        ],
        'APP_LOCALE' => [
            'fr-CA',
            'english',
            'APP_LOCALE must contain a two-letter language code optionally followed by a two-letter region code. '
                . 'Use a locale such as en, fr, fr_CA or en-US.',
        ],
    ];

    /**
     * A valid winner must replace invalid lower-priority values before conversion.
     *
     * @param array<string, string> $system
     */
    #[DataProvider('validOverrides')]
    public function testValidOverrideReachesTypedConfiguration(
        string $key,
        string $default,
        string $local,
        array $system,
        string $expected,
    ): void {
        $this->writeEnvironmentFile('.env', $default);
        $this->writeEnvironmentFile('.env.local', $local);
        $values = new EnvironmentLoader()->load($this->directory, $system);

        $this->assertSame($expected, $values[$key]);
        $config = ApplicationConfig::fromEnvironment($values);

        match ($key) {
            'APP_NAME' => $this->assertSame('Home', $config->name),
            'APP_ENV' => $this->assertSame(Environment::Testing, $config->environment),
            'APP_DEBUG' => $this->assertFalse($config->debug),
            'APP_TIMEZONE' => $this->assertSame('UTC', $config->timezone->getName()),
            'APP_LOCALE' => $this->assertSame('fr_CA', $config->locale),
            default => $this->fail('Unexpected application key.'),
        };
    }

    /**
     * Confirm the loader preserves invalid raw values until typed validation.
     *
     * @param array<string, string> $system
     */
    #[DataProvider('invalidWinners')]
    public function testInvalidWinnerCannotFallBack(
        string $key,
        string $default,
        string $local,
        array $system,
        string $invalid,
        string $message,
    ): void {
        $this->writeEnvironmentFile('.env', $default);
        $this->writeEnvironmentFile('.env.local', $local);
        $values = new EnvironmentLoader()->load($this->directory, $system);

        $this->assertSame($invalid, $values[$key]);
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIs($message);
        ApplicationConfig::fromEnvironment($values);
    }

    /**
     * Production safety depends on the final pair, even across different files.
     *
     * @param array<string, string> $system
     */
    #[DataProvider('debugConflicts')]
    public function testRejectsDebugInResolvedProduction(string $default, string $local, array $system): void
    {
        $this->writeEnvironmentFile('.env', $default);
        $this->writeEnvironmentFile('.env.local', $local);
        $values = new EnvironmentLoader()->load($this->directory, $system);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIs(
            'APP_DEBUG cannot be enabled when APP_ENV is production. Set APP_DEBUG=false to disable debug mode.'
        );
        ApplicationConfig::fromEnvironment($values);
    }

    /**
     * A higher-priority assignment cannot hide a malformed file or an unknown key.
     *
     * @param class-string<InvalidEnvironmentFileException|InvalidEnvironmentKeyException> $exception
     */
    #[DataProvider('invalidSources')]
    public function testRejectsInvalidSourceBeforeMerging(
        string $file,
        string $contents,
        string $exception,
        string $message,
    ): void {
        $this->writeEnvironmentFile($file, $contents);
        $this->expectException($exception);
        $this->expectExceptionMessageIs($message);

        new EnvironmentLoader()->load($this->directory, ['APP_NAME' => 'Home', 'TYPO' => 'ignored']);
    }

    /**
     * Combine individually valid inputs into a forbidden production configuration.
     *
     * @return iterable<string, array{string, string, array<string, string>}>
     */
    public static function debugConflicts(): iterable
    {
        yield 'local enables debug' => ['APP_ENV=production', 'APP_DEBUG=on', []];
        yield 'local switches environment' => ["APP_ENV=local\nAPP_DEBUG=1", 'APP_ENV=PRODUCTION', []];
        yield 'system enables debug' => ['APP_ENV=local', 'APP_ENV=production', ['APP_DEBUG' => 'YES']];
    }

    /**
     * Invalid winners from every source must produce identical diagnostics.
     *
     * @return iterable<string, array{string, string, string, array<string, string>, string, string}>
     */
    public static function invalidWinners(): iterable
    {
        foreach (self::SETTINGS as $key => [$valid, $invalid, $message]) {
            $good = "$key=$valid";
            $bad = "$key=$invalid";
            yield "$key default" => [$key, $bad, '', [], $invalid, $message];
            yield "$key local" => [$key, $good, $bad, [], $invalid, $message];
            yield "$key system" => [$key, $good, $good, [$key => $invalid], $invalid, $message];
        }
    }

    /**
     * Each diagnostic must identify the file containing the error.
     *
     * @return iterable<string, array{string, string,
     *     class-string<InvalidEnvironmentFileException|InvalidEnvironmentKeyException>, string}>
     */
    public static function invalidSources(): iterable
    {
        foreach (['.env', '.env.local'] as $file) {
            yield "$file malformed" => [
                $file,
                'APP_NAME="unterminated',
                InvalidEnvironmentFileException::class,
                sprintf('Invalid syntax in environment file "%s".', $file),
            ];
            yield "$file unregistered" => [
                $file,
                'TYPO=example',
                InvalidEnvironmentKeyException::class,
                sprintf('Unknown environment variable "TYPO" in "%s".', $file),
            ];
        }
    }

    /**
     * Cover both override levels, including a zero string and a blank name.
     *
     * @return iterable<string, array{string, string, string, array<string, string>, string}>
     */
    public static function validOverrides(): iterable
    {
        foreach (self::SETTINGS as $key => [$valid, $invalid]) {
            $bad = "$key=$invalid";
            yield "$key local replaces default" => [$key, $bad, "$key=$valid", [], $valid];
            yield "$key system replaces both" => [$key, $bad, $bad, [$key => $valid], $valid];
        }
    }
}
