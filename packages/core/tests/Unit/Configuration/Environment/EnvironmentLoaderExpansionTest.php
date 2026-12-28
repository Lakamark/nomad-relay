<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verify file-local interpolation order, syntax and resource limits.
 */
final class EnvironmentLoaderExpansionTest extends EnvironmentLoaderTestCase
{
    /**
     * Report errors without disclosing values, paths or previous exceptions.
     */
    #[DataProvider('invalidFiles')]
    public function testRejectsInvalidExpansion(string $file, string $contents, string $reason): void
    {
        $this->writeEnvironmentFile($file, $contents);

        try {
            (new EnvironmentLoader())->load($this->directory, []);
            $this->fail('The invalid expansion was accepted.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertSame(sprintf($reason, $file), $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }
    }

    /**
     * Exercise each invalid input independently in both supported files.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function invalidFiles(): iterable
    {
        $order = 'Invalid reference order in environment file "%s".';
        $syntax = 'Invalid syntax in environment file "%s".';
        $limit = 'Expansion limit exceeded in environment file "%s".';
        $double = 'APP_NAME=$APP_NAME$APP_NAME' . "\n";

        $cases = [
            'self' => ['APP_NAME=$APP_NAME', $order],
            'self fallback' => ['APP_NAME=${APP_NAME:-x}', $order],
            'forward' => ['APP_NAME=$APP_ENV' . "\nAPP_ENV=local", $order],
            'cycle' => ['APP_NAME=$APP_ENV' . "\n" . 'APP_ENV=$APP_NAME', $order],
            'three keys' => [implode("\n", [
                'APP_NAME=${APP_ENV}',
                'APP_ENV=$APP_LOCALE',
                'APP_LOCALE=$APP_NAME',
            ]), $order],
            'nested' => ['APP_NAME=${NONE:-${APP_ENV}}', $syntax],
            'empty' => ['APP_NAME=${}', $syntax],
            'unclosed' => ['APP_NAME=${MISSING', $syntax],
            'invalid operator' => ['APP_NAME=${NONE:=value}', $syntax],
            'overflow' => ["APP_NAME=x\n" . str_repeat($double, 17), $limit],
            'dense' => ['APP_NAME=' . str_repeat('$A', 257), $limit],
            'combined' => [
                "APP_NAME=x\n" . str_repeat($double, 16) . str_repeat('APP_NAME=$APP_NAME' . "\n", 15),
                $limit,
            ],
        ];

        foreach (['.env', '.env.local'] as $file) {
            foreach ($cases as $label => [$contents, $reason]) {
                yield $file . ' ' . $label => [$file, $contents, $reason];
            }
        }
    }

    /**
     * Preserve compatible expressions and inclusive size boundaries.
     */
    #[DataProvider('validFiles')]
    public function testAcceptsValidExpansion(string $contents, string $expected): void
    {
        $this->writeEnvironmentFile('.env', $contents);
        $result = (new EnvironmentLoader())->load($this->directory, []);
        $this->assertSame($expected, $result['APP_NAME']);
    }

    /**
     * Cover previously defined values, missing names and protected literals.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function validFiles(): iterable
    {
        yield 'previous value' => ["APP_NAME=old\n" . 'APP_NAME=${APP_NAME}-new', 'old-new'];
        yield 'quoted' => ["APP_NAME='\${APP_NAME}'", '${APP_NAME}'];
        yield 'fallback' => ['APP_NAME=${MISSING:-ok}', 'ok'];
        yield 'absent' => ['APP_NAME=$MISSING', ''];
        yield 'count boundary' => ['APP_NAME=' . str_repeat('$A', 256), ''];
        yield 'byte boundary' => [
            "APP_NAME=x\n" . str_repeat('APP_NAME=$APP_NAME$APP_NAME' . "\n", 16),
            str_repeat('x', 65536),
        ];
    }
}
