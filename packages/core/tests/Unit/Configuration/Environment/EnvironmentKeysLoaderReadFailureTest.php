<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentKeysLoader;
use NomadRelay\Exception\Configuration\EnvironmentKeysLoadException;
use NomadRelay\Tests\Fixtures\Configuration\UnreadableEnvironmentStream;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Verifies environment key configuration loading failures
 * using a controlled stream wrapper independent from
 * operating system permissions.
 */
final class EnvironmentKeysLoaderReadFailureTest extends TestCase
{
    private const string SCHEME = 'nomadrelayunreadablekeys';

    private const string CONFIGURATION_FILE =
        'nomadrelayunreadablekeys://application/environment.php';

    /**
     * Directory containing environment key configuration fixtures.
     */
    private const string FIXTURES_DIRECTORY =
        __DIR__ . '/../../../Fixtures/Configuration/EnvironmentKeys/';

    /**
     * Register an isolated stream wrapper for each test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $registered = stream_wrapper_register(
            self::SCHEME,
            UnreadableEnvironmentStream::class
        );

        if (!$registered) {
            throw new RuntimeException(
                'Unable to register the unreadable environment keys stream.'
            );
        }
    }

    /**
     * Unregister the stream wrapper and clear cached file metadata.
     */
    protected function tearDown(): void
    {
        try {
            stream_wrapper_unregister(self::SCHEME);

            clearstatcache();
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Ensure an existing configuration file that cannot be
     * opened is rejected without propagating PHP warnings.
     */
    public function testRejectsUnreadableConfigurationFileWithoutWarnings(): void
    {
        $this->assertFileExists(self::CONFIGURATION_FILE);
        $this->assertTrue(is_file(self::CONFIGURATION_FILE));

        $loader = new EnvironmentKeysLoader();

        $warnings = [];

        set_error_handler(
            static function (
                int $severity,
                string $message,
            ) use (&$warnings): bool {
                $warnings[] = $message;

                return true;
            },
            E_WARNING
        );

        try {
            $loader->load(self::CONFIGURATION_FILE);

            $this->fail(
                'An unreadable environment configuration file must be rejected.'
            );
        } catch (EnvironmentKeysLoadException $exception) {
            $this->assertSame(
                'Unable to read the environment configuration file.',
                $exception->getMessage()
            );

            $this->assertNull($exception->getPrevious());

            $this->assertSame(
                [],
                $warnings,
                'Environment keys loading must not propagate PHP warnings.'
            );
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Ensure the previous error handler is restored after
     * successfully loading environment key declarations.
     */
    public function testRestoresPreviousErrorHandlerAfterSuccessfulLoad(): void
    {
        $loader = new EnvironmentKeysLoader();

        $handler = static fn (): bool => true;

        set_error_handler($handler);

        try {
            $loader->load(self::FIXTURES_DIRECTORY . 'empty.php');

            $currentHandler = set_error_handler(
                static fn (): bool => true
            );

            restore_error_handler();

            $this->assertSame($handler, $currentHandler);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Ensure the previous error handler is restored when
     * the configuration file cannot be opened.
     */
    public function testRestoresPreviousErrorHandlerAfterReadFailure(): void
    {
        $loader = new EnvironmentKeysLoader();

        $handler = static fn (): bool => true;

        set_error_handler($handler);

        try {
            $loader->load(self::CONFIGURATION_FILE);

            $this->fail('An unreadable configuration file must be rejected.');
        } catch (EnvironmentKeysLoadException $exception) {
            $this->assertSame(
                'Unable to read the environment configuration file.',
                $exception->getMessage()
            );

            $currentHandler = set_error_handler(
                static fn (): bool => true
            );

            restore_error_handler();

            $this->assertSame($handler, $currentHandler);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Ensure exceptions thrown by the configuration file are
     * propagated without being converted into loading exceptions.
     *
     * The previous error handler must also be restored.
     */
    public function testPreservesConfigurationExceptionAndRestoresErrorHandler(): void
    {
        $loader = new EnvironmentKeysLoader();

        $handler = static fn (): bool => true;

        set_error_handler($handler);

        try {
            $loader->load(
                self::FIXTURES_DIRECTORY . 'throws-exception.php'
            );

            $this->fail('The configuration exception must be propagated.');
        } catch (RuntimeException $exception) {
            $this->assertSame(RuntimeException::class, $exception::class);

            $this->assertSame(
                'Configuration execution failed.',
                $exception->getMessage()
            );

            $currentHandler = set_error_handler(
                static fn (): bool => true
            );

            restore_error_handler();

            $this->assertSame($handler, $currentHandler);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Ensure warnings originating from the configuration file
     * are delegated to the previously registered error handler.
     */
    public function testDelegatesConfigurationWarningsToPreviousErrorHandler(): void
    {
        $loader = new EnvironmentKeysLoader();

        $configurationFile = self::FIXTURES_DIRECTORY . 'warning.php';

        $this->assertFileExists($configurationFile);

        $warnings = [];

        set_error_handler(
            static function (
                int $severity,
                string $message,
                string $file,
            ) use (&$warnings): bool {
                $warnings[] = [
                    'severity' => $severity,
                    'file' => $file,
                ];

                return true;
            },
            E_WARNING
        );

        try {
            $loader->load($configurationFile);

            $this->assertCount(1, $warnings);
            $this->assertSame(E_WARNING, $warnings[0]['severity']);
            $this->assertSame(
                realpath($configurationFile),
                realpath($warnings[0]['file'])
            );
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Ensure configuration warnings are not forwarded to a
     * previously registered handler that excludes E_WARNING.
     *
     * Loading environment key declarations must preserve the
     * application's error handler registration semantics.
     */
    public function testRespectsPreviousErrorHandlerMask(): void
    {
        $loader = new EnvironmentKeysLoader();

        $configurationFile = self::FIXTURES_DIRECTORY . 'warning.php';

        $this->assertFileExists($configurationFile);

        $receivedErrors = [];

        set_error_handler(
            static function (
                int $severity,
                string $message,
            ) use (&$receivedErrors): bool {
                $receivedErrors[] = $severity;

                return true;
            },
            E_NOTICE
        );

        $previousReporting = error_reporting();

        try {
            error_reporting($previousReporting & ~E_WARNING);

            $loader->load($configurationFile);

            $this->assertSame(
                [],
                $receivedErrors,
                'The previous error handler must not receive excluded error levels.'
            );
        } finally {
            error_reporting($previousReporting);

            restore_error_handler();
        }
    }
}
