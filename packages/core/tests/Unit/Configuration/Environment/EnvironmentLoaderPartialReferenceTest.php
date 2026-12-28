<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeys;
use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Validate missing references only for the winning required assignment.
 */
final class EnvironmentLoaderPartialReferenceTest extends EnvironmentLoaderTestCase
{
    /**
     * A prefix or suffix must not hide a missing part of a required value.
     */
    #[DataProvider('incompleteValues')]
    public function testRejectsPartialRequiredValue(string $file, string $contents): void
    {
        $this->writeEnvironmentFile($file, $contents);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIs('Required environment variable "TOKEN" contains an unresolved reference.');

        $this->loader()->load($this->directory, []);
    }

    /**
     * Include indirect references, mixed expressions and same-file reassignment.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function incompleteValues(): iterable
    {
        $cases = [
            'prefix' => 'TOKEN=prefix-${MISSING}',
            'suffix' => 'TOKEN="${MISSING}-suffix"',
            'simple' => 'TOKEN=prefix-$MISSING',
            'mixed' => "APP_NAME=ok\n" . 'TOKEN=$APP_NAME-$MISSING',
            'indirect' => 'APP_NAME=prefix-$MISSING' . "\n" . 'TOKEN=$APP_NAME',
            'empty indirect' => 'APP_NAME=$MISSING' . "\n" . 'TOKEN=prefix-$APP_NAME',
            'previous' => 'TOKEN=prefix-$MISSING' . "\n" . 'TOKEN=$TOKEN-more',
        ];

        foreach (['.env', '.env.local'] as $file) {
            foreach ($cases as $label => $contents) {
                yield $file . ' ' . $label => [$file, $contents];
            }
        }
    }

    /**
     * Keep literals, explicit defaults and higher priority values intact.
     *
     * @param array<string, string> $system
     */
    #[DataProvider('completeValues')]
    public function testAcceptsCompleteWinner(string $file, string $local, array $system, string $expected): void
    {
        $this->writeEnvironmentFile('.env', $file);
        $this->writeEnvironmentFile('.env.local', $local);

        $this->assertSame($expected, $this->loader()->load($this->directory, $system)['TOKEN']);
    }

    /**
     * Provide controls for precedence and missing versus intentionally empty data.
     *
     * @return iterable<string, array{string, string, array<string, string>, string}>
     */
    public static function completeValues(): iterable
    {
        $partial = 'TOKEN=demo-$MISSING';

        yield 'local override' => [$partial, 'TOKEN=local', [], 'local'];
        yield 'system override' => ['', $partial, ['TOKEN' => 'system'], 'system'];
        yield 'same file override' => [$partial . "\nTOKEN=last", '', [], 'last'];
        yield 'quoted' => ["TOKEN='demo-\$MISSING'", '', [], 'demo-$MISSING'];
        yield 'fallback' => ['TOKEN=demo-${MISSING:-ok}', '', [], 'demo-ok'];
        yield 'explicit empty fallback' => ['TOKEN=demo-${MISSING:-}', '', [], 'demo-'];
        yield 'defined empty' => ["APP_NAME=\n" . 'TOKEN=demo-$APP_NAME', '', [], 'demo-'];
        yield 'fallback replaces missing' => [
            'APP_NAME=$MISSING' . "\n" . 'TOKEN=${APP_NAME:-ok}',
            '',
            [],
            'ok',
        ];
        yield 'optional only' => ['APP_NAME=demo-$MISSING' . "\nTOKEN=ok", '', [], 'ok'];
    }

    /**
     * Create an isolated loader with a single application requirement.
     */
    private function loader(): EnvironmentLoader
    {
        return new EnvironmentLoader(new EnvironmentKeys(required: ['TOKEN']));
    }
}
