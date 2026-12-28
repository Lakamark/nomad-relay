<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Configuration;

use NomadRelay\Configuration\ApplicationConfig;
use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Tests\Unit\Configuration\Environment\EnvironmentLoaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use SensitiveParameterValue;

/**
 * Check the exception boundary between resolved settings and typed configuration.
 */
final class EnvironmentConfigurationSecurityTest extends EnvironmentLoaderTestCase
{
    /**
     * Enable argument capture to exercise redaction even on hardened PHP installations.
     */
    #[DataProvider('invalidSettings')]
    public function testValidationRedactsResolvedValues(string $key, bool $system): void
    {
        $secret = 'synthetic-' . bin2hex(random_bytes(16));
        $raw = match ($key) {
            'APP_NAME' => '   ',
            'APP_DEBUG' => $system ? 'true' : $secret,
            default => $secret,
        };

        $this->writeEnvironmentFile('.env', "WEATHER_API_KEY=$secret\nAPP_NAME=$secret");
        $overrides = [];
        if ($system) {
            $overrides[$key] = $raw;
        } else {
            $this->writeEnvironmentFile('.env.local', sprintf("%s='%s'", $key, $raw));
        }

        $loader = new EnvironmentLoader(new EnvironmentKeys(required: ['WEATHER_API_KEY']));
        $resolved = $loader->load($this->directory, $overrides);
        $this->assertSame($secret, $resolved['WEATHER_API_KEY']);
        $this->assertSame($raw, $resolved[$key]);

        $previous = ini_set('zend.exception_ignore_args', '0');
        $this->assertNotFalse($previous);

        try {
            ApplicationConfig::fromEnvironment($resolved);
            $this->fail('Invalid settings must prevent application startup.');
        } catch (InvalidConfigurationException $exception) {
            $this->assertStringContainsString($key, $exception->getMessage());
            $this->assertNull($exception->getPrevious());
            $this->assertStringNotContainsString($secret, (string) $exception);

            $foundFactory = false;
            foreach ($exception->getTrace() as $frame) {
                if (($frame['class'] ?? null) !== ApplicationConfig::class) {
                    continue;
                }

                $arguments = $frame['args'] ?? [];
                $this->assertStringNotContainsString($secret, json_encode($arguments, JSON_THROW_ON_ERROR));

                if ($frame['function'] === 'fromEnvironment') {
                    $foundFactory = true;
                    $this->assertInstanceOf(SensitiveParameterValue::class, $arguments[0] ?? null);
                }
            }

            $this->assertTrue($foundFactory, 'The trace must include the configuration factory.');
        } finally {
            ini_set('zend.exception_ignore_args', $previous);
        }
    }

    /**
     * Exercise each parser and the production debug guard with a separate custom secret.
     *
     * @return iterable<string, array{string, bool}>
     */
    public static function invalidSettings(): iterable
    {
        foreach (['APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_TIMEZONE', 'APP_LOCALE'] as $key) {
            yield $key . ' from local file' => [$key, false];
            yield $key . ' from system' => [$key, true];
        }
    }
}
