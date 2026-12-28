<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * Verifies that environment variable interpolation respects
 * the isolation boundaries of the environment loader.
 *
 * All external variables contain synthetic values and are
 * restored after each test.
 */
final class EnvironmentLoaderInterpolationTest extends EnvironmentLoaderTestCase
{
    /**
     * Ensure an explicitly empty system environment prevents
     * interpolation from PHP superglobals and process variables.
     */
    #[DataProvider('externalInterpolationSources')]
    public function testExplicitEmptyEnvironmentIsolatesInterpolation(
        string $filename,
        string $source,
        string $expression,
    ): void {
        $name = $this->createVariableName();
        $secret = $this->createSyntheticSecret();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=' . str_replace('VARIABLE', $name, $expression)
        );

        $this->withExternalVariable(
            $source,
            $name,
            $secret,
            function () use ($secret): void {
                $loader = new EnvironmentLoader();

                $environment = $loader->load(
                    projectDirectory: $this->directory,
                    systemEnvironment: [],
                );

                $this->assertArrayHasKey('APP_NAME', $environment);

                $this->assertStringNotContainsString(
                    $secret,
                    $environment['APP_NAME'],
                    'External variables must not bypass explicit environment isolation.'
                );

                $this->assertSame(
                    '',
                    $environment['APP_NAME']
                );
            }
        );
    }

    /**
     * Ensure unregistered external variables cannot be exposed
     * indirectly through an allowed environment variable.
     */
    #[DataProvider('externalInterpolationSources')]
    public function testUnregisteredExternalVariablesCannotBeInterpolated(
        string $filename,
        string $source,
        string $expression,
    ): void {
        $name = $this->createVariableName();
        $secret = $this->createSyntheticSecret();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=' . str_replace('VARIABLE', $name, $expression)
        );

        $this->withExternalVariable(
            $source,
            $name,
            $secret,
            function () use ($name, $secret): void {
                $loader = new EnvironmentLoader();

                $environment = $loader->load(
                    projectDirectory: $this->directory,
                );

                $this->assertArrayNotHasKey($name, $environment);

                $this->assertStringNotContainsString(
                    $secret,
                    $environment['APP_NAME'],
                    'Unregistered external variables must remain inaccessible.'
                );
            }
        );
    }

    /**
     * Ensure explicitly supplied unregistered variables cannot
     * participate in environment file interpolation.
     */
    #[DataProvider('interpolationExpressions')]
    public function testUnregisteredExplicitVariablesCannotBeInterpolated(
        string $filename,
        string $expression,
    ): void {
        $name = $this->createVariableName();
        $secret = $this->createSyntheticSecret();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=' . str_replace('VARIABLE', $name, $expression)
        );

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [$name => $secret],
        );

        $this->assertArrayNotHasKey($name, $environment);

        $this->assertSame(
            ['APP_NAME' => ''],
            $environment
        );
    }

    /**
     * Ensure registered variables declared earlier in the same
     * environment file remain available for interpolation.
     */
    #[DataProvider('registeredInterpolations')]
    public function testAllowsRegisteredFileInterpolation(
        string $filename,
        string $contents,
        string $expectedName,
    ): void {
        $this->writeEnvironmentFile($filename, $contents);

        $loader = new EnvironmentLoader();

        $environment = $loader->load(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertSame(
            $expectedName,
            $environment['APP_NAME']
        );
    }

    /**
     * Ensure single-quoted expressions remain literal even
     * when the referenced external variable exists.
     */
    #[DataProvider('externalVariableSources')]
    public function testPreservesSingleQuotedExpressions(
        string $filename,
        string $source,
    ): void {
        $name = $this->createVariableName();
        $secret = $this->createSyntheticSecret();

        $expression = '${' . $name . '}';

        $this->writeEnvironmentFile(
            $filename,
            "APP_NAME='" . $expression . "'"
        );

        $this->withExternalVariable(
            $source,
            $name,
            $secret,
            function () use ($expression): void {
                $loader = new EnvironmentLoader();

                $environment = $loader->load(
                    projectDirectory: $this->directory,
                    systemEnvironment: [],
                );

                $this->assertSame(
                    $expression,
                    $environment['APP_NAME']
                );
            }
        );
    }

    /**
     * Ensure interpolation fallback values are used when the
     * referenced external variable is outside the allowed scope.
     */
    #[DataProvider('externalVariableSources')]
    public function testUsesFallbackForIsolatedExternalVariables(
        string $filename,
        string $source,
    ): void {
        $name = $this->createVariableName();
        $secret = $this->createSyntheticSecret();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=${' . $name . ':-NomadeHome}'
        );

        $this->withExternalVariable(
            $source,
            $name,
            $secret,
            function (): void {
                $loader = new EnvironmentLoader();

                $environment = $loader->load(
                    projectDirectory: $this->directory,
                    systemEnvironment: [],
                );

                $this->assertSame(
                    'NomadeHome',
                    $environment['APP_NAME']
                );
            }
        );
    }

    /**
     * Ensure loading an environment file does not modify
     * existing external environment variables.
     */
    #[DataProvider('externalVariableSources')]
    public function testPreservesExternalEnvironmentState(
        string $filename,
        string $source,
    ): void {
        $name = $this->createVariableName();
        $secret = $this->createSyntheticSecret();

        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME=${' . $name . '}'
        );

        $this->withExternalVariable(
            $source,
            $name,
            $secret,
            function () use ($name): void {
                $beforeEnvironment = $_ENV;
                $beforeServer = $_SERVER;
                $beforeProcess = getenv($name, true);

                $loader = new EnvironmentLoader();

                $loader->load(
                    projectDirectory: $this->directory,
                    systemEnvironment: [],
                );

                $this->assertTrue(
                    $beforeEnvironment === $_ENV,
                    'The loader must preserve the PHP environment superglobal.'
                );

                $this->assertTrue(
                    $beforeServer === $_SERVER,
                    'The loader must preserve the PHP server superglobal.'
                );

                $this->assertSame(
                    $beforeProcess,
                    getenv($name, true)
                );
            }
        );
    }

    /**
     * Provide supported external variable sources for both
     * default and local environment files.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function externalVariableSources(): iterable
    {
        foreach (['.env', '.env.local'] as $filename) {
            foreach (['env', 'server', 'process'] as $source) {
                yield $filename . ' using ' . $source => [
                    $filename,
                    $source,
                ];
            }
        }
    }

    /**
     * Provide interpolation expressions supported by Dotenv.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function interpolationExpressions(): iterable
    {
        $expressions = [
            'simple variable' => '$VARIABLE',
            'braced variable' => '${VARIABLE}',
            'double-quoted variable' => '"$VARIABLE"',
            'double-quoted braced variable' => '"${VARIABLE}"',
        ];

        foreach (['.env', '.env.local'] as $filename) {
            foreach ($expressions as $description => $expression) {
                yield $filename . ' ' . $description => [
                    $filename,
                    $expression,
                ];
            }
        }
    }

    /**
     * Combine external variable sources with supported
     * interpolation expressions and environment files.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function externalInterpolationSources(): iterable
    {
        foreach (self::interpolationExpressions() as $description => $data) {
            [$filename, $expression] = $data;

            foreach (['env', 'server', 'process'] as $source) {
                yield $description . ' using ' . $source => [
                    $filename,
                    $source,
                    $expression,
                ];
            }
        }
    }

    /**
     * Provide valid interpolations between registered variables
     * declared within the same environment file.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function registeredInterpolations(): iterable
    {
        $cases = [
            'simple reference' => [
                "APP_LOCALE=fr_CA\n" . 'APP_NAME=$APP_LOCALE',
                'fr_CA',
            ],
            'braced reference' => [
                "APP_LOCALE=fr_CA\n" . 'APP_NAME=${APP_LOCALE}',
                'fr_CA',
            ],
            'double-quoted reference' => [
                "APP_LOCALE=fr_CA\n" . 'APP_NAME="${APP_LOCALE}"',
                'fr_CA',
            ],
            'reference with prefix' => [
                "APP_LOCALE=fr_CA\n" . 'APP_NAME=Dashboard-${APP_LOCALE}',
                'Dashboard-fr_CA',
            ],
            'reference with suffix' => [
                "APP_LOCALE=fr_CA\n" . 'APP_NAME=${APP_LOCALE}-Dashboard',
                'fr_CA-Dashboard',
            ],
            'multiple references' => [
                "APP_ENV=local\nAPP_LOCALE=fr_CA\n"
                . 'APP_NAME=${APP_ENV}-${APP_LOCALE}',
                'local-fr_CA',
            ],
            'numeric zero reference' => [
                "APP_DEBUG=0\n" . 'APP_NAME=${APP_DEBUG}',
                '0',
            ],
            'boolean string reference' => [
                "APP_DEBUG=false\n" . 'APP_NAME=${APP_DEBUG}',
                'false',
            ],
        ];

        foreach (['.env', '.env.local'] as $filename) {
            foreach ($cases as $description => $case) {
                yield $filename . ' ' . $description => [
                    $filename,
                    $case[0],
                    $case[1],
                ];
            }
        }
    }

    /**
     * Generate an isolated variable name that is absent from
     * all external environment sources.
     */
    private function createVariableName(): string
    {
        do {
            $name = 'NOMAD_RELAY_TEST_' . strtoupper(
                bin2hex(random_bytes(16))
            );
        } while (
            array_key_exists($name, $_ENV)
            || array_key_exists($name, $_SERVER)
            || getenv($name) !== false
        );

        return $name;
    }

    /**
     * Generate a synthetic secret without using real credentials.
     */
    private function createSyntheticSecret(): string
    {
        return 'synthetic-secret-' . bin2hex(random_bytes(16));
    }

    /**
     * Temporarily expose a synthetic variable through exactly
     * one external source and restore the original state.
     *
     * The variable name must originate from createVariableName().
     *
     * @param callable(): void $callback
     */
    private function withExternalVariable(
        string $source,
        string $name,
        string $value,
        callable $callback,
    ): void {
        try {
            switch ($source) {
                case 'env':
                    $_ENV[$name] = $value;
                    break;

                case 'server':
                    $_SERVER[$name] = $value;
                    break;

                case 'process':
                    if (!putenv($name . '=' . $value)) {
                        throw new RuntimeException(
                            'Unable to register the test environment variable.'
                        );
                    }

                    break;

                default:
                    throw new RuntimeException(
                        'Unsupported test environment source.'
                    );
            }

            $callback();
        } finally {
            unset($_ENV[$name], $_SERVER[$name]);

            if (getenv($name, true) !== false && !putenv($name)) {
                throw new RuntimeException(
                    'Unable to remove the test environment variable.'
                );
            }
        }
    }
}
