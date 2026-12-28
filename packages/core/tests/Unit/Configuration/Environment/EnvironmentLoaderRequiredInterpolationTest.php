<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Check required values after isolated file interpolation and system overrides.
 */
final class EnvironmentLoaderRequiredInterpolationTest extends EnvironmentLoaderTestCase
{
    /**
     * A missing reference alone resolves to an empty required value.
     */
    #[DataProvider('missingReferences')]
    public function testRejectsEmptyExpansion(string $file, string $expression): void
    {
        $this->writeEnvironmentFile($file, 'WEATHER_API_KEY=' . $expression);
        $loader = new EnvironmentLoader(new EnvironmentKeys(required: ['WEATHER_API_KEY']));

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIs('Required environment variable "WEATHER_API_KEY" must not be blank.');

        $loader->load($this->directory, []);
    }

    /**
     * Provide missing references in both supported files.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function missingReferences(): iterable
    {
        foreach (['.env', '.env.local'] as $file) {
            foreach (['$MISSING', '${MISSING}', '"${MISSING}"', '${MISSING:-}'] as $expression) {
                yield $file . ' ' . $expression => [$file, $expression];
            }
        }
    }

    /**
     * Verify literal dollars, UTF-8 offsets, fallbacks and final precedence.
     *
     * @param array<string, string> $system
     */
    #[DataProvider('resolvedValues')]
    public function testResolvesRequiredValue(string $contents, array $system, string $expected): void
    {
        $this->writeEnvironmentFile('.env', $contents);
        $loader = new EnvironmentLoader(new EnvironmentKeys(required: ['WEATHER_API_KEY']));

        $this->assertSame($expected, $loader->load($this->directory, $system)['WEATHER_API_KEY']);
    }

    /**
     * Provide non-secret values that must survive resolution.
     *
     * @return iterable<string, array{string, array<string, string>, string}>
     */
    public static function resolvedValues(): iterable
    {
        yield 'literal' => ["WEATHER_API_KEY='\${MISSING}'", [], '${MISSING}'];
        yield 'fallback' => ['WEATHER_API_KEY=${MISSING:-demo}', [], 'demo'];
        yield 'zero' => ["APP_DEBUG=0\n" . 'WEATHER_API_KEY=${APP_DEBUG:-demo}', [], '0'];
        yield 'UTF-8' => ["APP_NAME=Québec\n" . 'WEATHER_API_KEY="Été-$APP_NAME-${APP_NAME}"', [], 'Été-Québec-Québec'];
        yield 'single pass' => ["APP_NAME='\${MISSING}'\n" . 'WEATHER_API_KEY=$APP_NAME', [], '${MISSING}'];
        yield 'override' => ['WEATHER_API_KEY=${MISSING}', ['WEATHER_API_KEY' => 'demo'], 'demo'];
    }
}
