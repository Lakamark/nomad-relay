<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use NomadRelay\Configuration\EnvironmentLoader;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Tests\Fixtures\Configuration\UnreadableEnvironmentStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Verifies environment loading failures using a controlled
 * stream wrapper independent from operating system permissions.
 */
final class EnvironmentLoaderReadFailureTest extends TestCase
{
    private const string SCHEME = 'nomadrelayunreadable';

    private const string PROJECT_DIRECTORY =
        'nomadrelayunreadable://application';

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
                'Unable to register the unreadable environment stream.'
            );
        }
    }

    /**
     * Restore the original PHP stream configuration.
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
     * Ensure unreadable environment files produce explicit
     * exceptions without propagating filesystem warnings.
     */
    #[DataProvider('unreadableEnvironmentFiles')]
    public function testRejectsUnreadableEnvironmentFileWithoutWarnings(
        string $projectDirectory,
        string $filename,
    ): void {
        $loader = new EnvironmentLoader();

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
            $loader->load(
                projectDirectory: $projectDirectory,
                systemEnvironment: [],
            );

            $this->fail('An unreadable environment file must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertSame(
                sprintf(
                    'Unable to read environment file "%s".',
                    $filename
                ),
                $exception->getMessage()
            );

            $this->assertNull($exception->getPrevious());

            $this->assertSame(
                [],
                $warnings,
                'Environment loading must not propagate PHP warnings.'
            );
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Ensure the application's previous error handler is restored
     * after an unsuccessful environment file read.
     */
    #[DataProvider('unreadableEnvironmentFiles')]
    public function testRestoresPreviousErrorHandlerAfterReadFailure(
        string $projectDirectory,
        string $filename,
    ): void {
        $loader = new EnvironmentLoader();

        $handler = static fn (): bool => true;

        set_error_handler($handler);

        try {
            $loader->load(
                projectDirectory: $projectDirectory,
                systemEnvironment: [],
            );

            $this->fail('An unreadable environment file must be rejected.');
        } catch (InvalidEnvironmentFileException $exception) {
            $this->assertSame(
                sprintf(
                    'Unable to read environment file "%s".',
                    $filename
                ),
                $exception->getMessage()
            );

            $currentHandler = set_error_handler(
                static fn (): bool => true
            );

            restore_error_handler();

            $this->assertSame(
                $handler,
                $currentHandler,
                'The previous error handler must be restored after a read failure.'
            );
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Provide virtual application directories containing
     * unreadable environment files.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function unreadableEnvironmentFiles(): iterable
    {
        yield 'unreadable default environment file' => [
            self::PROJECT_DIRECTORY,
            '.env',
        ];

        yield 'unreadable local environment file' => [
            'nomadrelayunreadable://local-only',
            '.env.local',
        ];
    }
}
