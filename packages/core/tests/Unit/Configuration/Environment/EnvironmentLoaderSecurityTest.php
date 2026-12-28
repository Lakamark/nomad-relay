<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * Verifies that environment loading exceptions do not expose
 * sensitive configuration values or parser diagnostics.
 *
 * All sensitive values used by these tests are synthetic.
 * No actual credentials or system secrets are required.
 */
final class EnvironmentLoaderSecurityTest extends EnvironmentLoaderTestCase
{
    /**
     * Ensure malformed environment files do not expose their
     * sensitive contents through exception messages.
     */
    #[DataProvider('sensitiveEnvironmentFiles')]
    public function testDoesNotExposeSensitiveEnvironmentValues(
        string $filename,
        string $contents,
        string $sensitiveValue,
    ): void {
        $this->writeEnvironmentFile($filename, $contents);

        $loader = new EnvironmentLoader();

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('A malformed environment file must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertStringNotContainsString(
                $sensitiveValue,
                $exception->getMessage()
            );

            $this->assertStringNotContainsString(
                $contents,
                $exception->getMessage()
            );

            $this->assertSame(
                sprintf(
                    'Invalid syntax in environment file "%s".',
                    $filename
                ),
                $exception->getMessage()
            );
        }
    }

    /**
     * Ensure exception messages do not expose absolute
     * application directory paths.
     */
    #[DataProvider('environmentFilenames')]
    public function testDoesNotExposeAbsoluteEnvironmentPath(
        string $filename,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME="Unclosed value'
        );

        $loader = new EnvironmentLoader();

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('A malformed environment file must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertStringNotContainsString(
                $this->directory,
                $exception->getMessage()
            );

            $this->assertStringContainsString(
                $filename,
                $exception->getMessage()
            );
        }
    }

    /**
     * Ensure the original parser exception is not retained
     * because it may contain sensitive environment excerpts.
     */
    #[DataProvider('environmentFilenames')]
    public function testDoesNotRetainOriginalParserException(
        string $filename,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            'DB_PASSWORD="SyntheticSecret123'
        );

        $loader = new EnvironmentLoader();

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('A malformed environment file must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertNull(
                $exception->getPrevious(),
                'The original dotenv parser exception must not be retained.'
            );
        }
    }

    /**
     * Ensure explicitly supplied system environment values
     * are not exposed through loader stack trace arguments.
     *
     * Argument collection is temporarily enabled to verify
     * protection independently from the local PHP configuration.
     */
    #[DataProvider('sensitiveSystemVariableNames')]
    public function testDoesNotExposeSystemVariablesInStackTrace(
        string $variable,
    ): void {
        $this->writeEnvironmentFile(
            '.env',
            'APP_NAME="Unclosed value'
        );

        $sensitiveValue = 'synthetic-secret-' . bin2hex(random_bytes(16));

        $loader = new EnvironmentLoader();

        $previousSetting = ini_set('zend.exception_ignore_args', '0');

        if ($previousSetting === false) {
            throw new RuntimeException(
                'Unable to enable exception argument collection.'
            );
        }

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [
                    $variable => $sensitiveValue,
                ],
            );

            $this->fail('A malformed environment file must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $arguments = $this->extractEnvironmentTraceArguments($exception);

            $this->assertNotEmpty(
                $arguments,
                'The loader stack trace must contain inspectable arguments.'
            );

            $this->assertStringNotContainsString(
                $sensitiveValue,
                json_encode($arguments, JSON_THROW_ON_ERROR),
                'Sensitive system variables must be redacted from loader traces.'
            );
        } finally {
            ini_set('zend.exception_ignore_args', $previousSetting);
        }
    }

    /**
     * Ensure application directory paths are not exposed through
     * environment loader or exception factory arguments.
     *
     * PHP source file locations remain available for debugging.
     */
    #[DataProvider('environmentFilenames')]
    public function testDoesNotExposeEnvironmentPathsInStackTrace(
        string $filename,
    ): void {
        $this->writeEnvironmentFile(
            $filename,
            'APP_NAME="Unclosed value'
        );

        $loader = new EnvironmentLoader();

        $previousSetting = ini_set('zend.exception_ignore_args', '0');

        if ($previousSetting === false) {
            throw new RuntimeException(
                'Unable to enable exception argument collection.'
            );
        }

        try {
            $loader->load(
                projectDirectory: $this->directory,
                systemEnvironment: [],
            );

            $this->fail('A malformed environment file must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $arguments = $this->extractEnvironmentTraceArguments(
                $exception
            );

            $this->assertNotEmpty(
                $arguments,
                'Environment stack frames must contain inspectable arguments.'
            );

            $this->assertStringNotContainsString(
                basename($this->directory),
                json_encode($arguments, JSON_THROW_ON_ERROR),
                'Application directory paths must not appear in trace arguments.'
            );

            $this->assertSame(
                sprintf(
                    'Invalid syntax in environment file "%s".',
                    $filename
                ),
                $exception->getMessage()
            );
        } finally {
            ini_set('zend.exception_ignore_args', $previousSetting);
        }
    }

    /**
     * Provide malformed environment files containing synthetic
     * credentials and other sensitive configuration values.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function sensitiveEnvironmentFiles(): iterable
    {
        $cases = [
            'database password' => [
                'DB_PASSWORD="SyntheticPassword123',
                'SyntheticPassword123',
            ],

            'database username' => [
                'DB_USERNAME="SyntheticDatabaseUser',
                'SyntheticDatabaseUser',
            ],

            'API key' => [
                'API_KEY="SyntheticApiKey123',
                'SyntheticApiKey123',
            ],

            'access token' => [
                'ACCESS_TOKEN="SyntheticAccessToken123',
                'SyntheticAccessToken123',
            ],

            'refresh token' => [
                'REFRESH_TOKEN="SyntheticRefreshToken123',
                'SyntheticRefreshToken123',
            ],

            'application secret' => [
                'APP_SECRET="SyntheticApplicationSecret',
                'SyntheticApplicationSecret',
            ],

            'mail password' => [
                'MAIL_PASSWORD="SyntheticMailPassword',
                'SyntheticMailPassword',
            ],

            'connection string' => [
                'DATABASE_URL="mysql://user:SyntheticPassword@localhost/app',
                'SyntheticPassword',
            ],

            'sensitive value before malformed line' => [
                "DB_PASSWORD=SyntheticPreviousSecret\nAPP_NAME=\"Invalid",
                'SyntheticPreviousSecret',
            ],

            'sensitive value after malformed line' => [
                "APP_NAME\nDB_PASSWORD=SyntheticFollowingSecret",
                'SyntheticFollowingSecret',
            ],

            'sensitive value inside comment' => [
                "# SyntheticCommentSecret\nAPP_NAME=\"Invalid",
                'SyntheticCommentSecret',
            ],

            'sensitive value with special characters' => [
                'APP_SECRET="Synthetic!Secret#123',
                'Synthetic!Secret#123',
            ],

            'sensitive application name' => [
                'APP_NAME="SyntheticPrivateDashboard',
                'SyntheticPrivateDashboard',
            ],

            'multiple sensitive values' => [
                "API_KEY=SyntheticApiKey\nDB_PASSWORD=\"SyntheticDatabaseSecret",
                'SyntheticDatabaseSecret',
            ],

            'Windows environment file' => [
                "APP_ENV=local\r\nAPP_SECRET=\"SyntheticWindowsSecret\r\n",
                'SyntheticWindowsSecret',
            ],
        ];

        foreach (['.env', '.env.local'] as $filename) {
            foreach ($cases as $description => [$contents, $sensitiveValue]) {
                yield $filename . ' - ' . $description => [
                    $filename,
                    $contents,
                    $sensitiveValue,
                ];
            }
        }
    }

    /**
     * Provide supported runtime environment filenames.
     *
     * @return iterable<string, array{string}>
     */
    public static function environmentFilenames(): iterable
    {
        yield 'default environment file' => ['.env'];

        yield 'local environment file' => ['.env.local'];
    }

    /**
     * Provide system variable names whose values must remain
     * protected when environment loading fails.
     *
     * @return iterable<string, array{string}>
     */
    public static function sensitiveSystemVariableNames(): iterable
    {
        yield 'database password' => ['DB_PASSWORD'];

        yield 'database URL' => ['DATABASE_URL'];

        yield 'API key' => ['API_KEY'];

        yield 'access token' => ['ACCESS_TOKEN'];

        yield 'refresh token' => ['REFRESH_TOKEN'];

        yield 'application secret' => ['APP_SECRET'];

        yield 'mail password' => ['MAIL_PASSWORD'];

        yield 'custom application variable' => ['CUSTOM_SECRET'];

        yield 'built-in application variable' => ['APP_NAME'];
    }

    /**
     * Extract arguments from environment loading and exception
     * factory stack frames.
     *
     * PHPUnit internals and unrelated application frames are
     * excluded from the inspection.
     *
     * @return list<array<array-key, mixed>>
     */
    private function extractEnvironmentTraceArguments(
        InvalidEnvironmentFileException $exception,
    ): array {
        $arguments = [];

        $classes = [
            EnvironmentLoader::class,
            InvalidEnvironmentFileException::class,
        ];

        foreach ($exception->getTrace() as $frame) {
            if (!in_array($frame['class'] ?? null, $classes, true)) {
                continue;
            }

            if (isset($frame['args'])) {
                $arguments[] = $frame['args'];
            }
        }

        return $arguments;
    }
}
