<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Command\BuiltIn;

use ArrayObject;
use Error;
use InvalidArgumentException;
use LogicException;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use TypeError;

/**
 * Tests diagnostic command behavior when an inspection fails.
 */
final class DiagnosticRunCommandFailureTest extends TestBase
{
    /**
     * Verifies that a failed execution does not contaminate
     * subsequent executions of the same command instance.
     */
    public function testRecoversAfterDiagnosticFailure(): void
    {
        $initialResult = DiagnosticResultFixture::cacheExpired();
        $recoveryResult = DiagnosticResultFixture::configurationValid();

        $initial = FakeDiagnostic::withResults($initialResult);

        $failing = FakeDiagnostic::failing(
            new RuntimeException('Internal diagnostic failure.'),
        );

        $remaining = FakeDiagnostic::empty();
        $recovery = FakeDiagnostic::withResults($recoveryResult);

        /** @var ArrayObject<int, DiagnosticInterface> $diagnostics */
        $diagnostics = new ArrayObject([
            $initial,
            $failing,
            $remaining,
        ]);

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: $diagnostics,
        );

        $tester = $this->console
            ->createCommandTester($command);

        // First execution fails during diagnostic inspection.
        $firstExecution = $tester->run([]);

        $this->assertSame(
            Command::FAILURE,
            $firstExecution->statusCode,
        );

        $this->assertStringContainsString(
            'Diagnostic execution failed.',
            $firstExecution->getDisplay(),
        );

        $this->assertSame(1, $initial->inspectionCount());
        $this->assertSame(1, $failing->inspectionCount());
        $this->assertSame(0, $remaining->inspectionCount());
        $this->assertSame(0, $recovery->inspectionCount());

        // Replace the diagnostics without recreating the command.
        $diagnostics->exchangeArray([$recovery]);

        // Second execution must produce an independent report.
        $secondExecution = $tester->run([]);
        $output = $secondExecution->getDisplay();

        $this->assertSame(
            Command::SUCCESS,
            $secondExecution->statusCode,
        );

        $this->assertStringContainsString(
            $recoveryResult->code,
            $output,
        );

        $this->assertStringContainsString(
            $recoveryResult->message,
            $output,
        );

        $this->assertStringNotContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        $this->assertStringNotContainsString(
            'Internal diagnostic failure.',
            $output,
        );

        $this->assertStringNotContainsString(
            $initialResult->code,
            $output,
        );

        $this->assertStringNotContainsString(
            $initialResult->message,
            $output,
        );

        $this->assertSame(1, $initial->inspectionCount());
        $this->assertSame(1, $failing->inspectionCount());
        $this->assertSame(0, $remaining->inspectionCount());
        $this->assertSame(1, $recovery->inspectionCount());
    }

    /**
     * Verifies that an inspection failure interrupts execution,
     * returns a failure exit code and prevents the presentation
     * of incomplete diagnostic results.
     */
    #[DataProvider('diagnosticFailureProvider')]
    public function testHandlesDiagnosticFailure(
        Throwable $failure,
    ): void {
        $initialResult = DiagnosticResultFixture::configurationValid();
        $remainingResult = DiagnosticResultFixture::cacheExpired();

        $first = FakeDiagnostic::withResults($initialResult);
        $failing = FakeDiagnostic::failing($failure);
        $remaining = FakeDiagnostic::withResults($remainingResult);

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [
                $first,
                $failing,
                $remaining,
            ],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run([]);
        $output = $result->getOutput();

        $this->assertSame(
            Command::FAILURE,
            $result->statusCode,
        );

        $this->assertSame(1, $first->inspectionCount());
        $this->assertSame(1, $failing->inspectionCount());
        $this->assertSame(0, $remaining->inspectionCount());

        $this->assertStringContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        $this->assertStringNotContainsString(
            $failure->getMessage(),
            $output,
        );

        $this->assertStringNotContainsString(
            $initialResult->code,
            $output,
        );

        $this->assertStringNotContainsString(
            $initialResult->message,
            $output,
        );

        $this->assertStringNotContainsString(
            $remainingResult->code,
            $output,
        );

        $this->assertStringNotContainsString(
            $remainingResult->message,
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostics registered.',
            $output,
        );

        $this->assertStringNotContainsString(
            'No diagnostic results.',
            $output,
        );
    }

    /**
     * Verifies that diagnostic failures never expose sensitive
     * exception details, regardless of the console verbosity level.
     *
     * @param list<string> $sensitiveValues
     * @param OutputInterface::VERBOSITY_* $verbosity
     */
    #[DataProvider('sensitiveDiagnosticFailureProvider')]
    public function testProtectsSensitiveExceptionDetails(
        Throwable $failure,
        array $sensitiveValues,
        int $verbosity,
    ): void {
        $diagnostic = FakeDiagnostic::failing($failure);

        $command = new DiagnosticRunCommand(
            runner: new DiagnosticRunner(),
            diagnostics: [$diagnostic],
        );

        $tester = $this->console
            ->createCommandTester($command);

        $result = $tester->run(
            input: [],
            verbosity: $verbosity,
        );

        $output = $result->getDisplay();

        $this->assertSame(
            Command::FAILURE,
            $result->statusCode,
        );

        $this->assertSame(1, $diagnostic->inspectionCount());

        $this->assertStringContainsString(
            'Diagnostic execution failed.',
            $output,
        );

        foreach ($sensitiveValues as $sensitiveValue) {
            $this->assertStringNotContainsString(
                $sensitiveValue,
                $output,
            );
        }

        $this->assertStringNotContainsString(
            $failure::class,
            $output,
        );

        $this->assertStringNotContainsString(
            $failure->getFile(),
            $output,
        );

        $this->assertStringNotContainsString(
            'Stack trace:',
            $output,
        );
    }

    /**
     * Provides exceptions and PHP errors that may occur
     * during diagnostic inspection.
     *
     * @return iterable<string, array{Throwable}>
     */
    public static function diagnosticFailureProvider(): iterable
    {
        yield 'runtime exception' => [
            new RuntimeException('Weather service unavailable.'),
        ];

        yield 'logic exception' => [
            new LogicException('Invalid diagnostic state.'),
        ];

        yield 'invalid argument exception' => [
            new InvalidArgumentException('Invalid service configuration.'),
        ];

        yield 'type error' => [
            new TypeError('Unexpected diagnostic return type.'),
        ];

        yield 'PHP error' => [
            new Error('Unexpected internal service error.'),
        ];

        yield 'exception with previous exception' => [
            new RuntimeException(
                message: 'Diagnostic initialization failed.',
                previous: new LogicException('Internal configuration failure.'),
            ),
        ];
    }

    /**
     * Provides sensitive diagnostic failures combined with every
     * supported non-quiet console verbosity level.
     *
     * @return iterable<string, array{
     *     Throwable,
     *     list<string>,
     *     OutputInterface::VERBOSITY_*
     * }>
     */
    public static function sensitiveDiagnosticFailureProvider(): iterable
    {
        $verbosityLevels = [
            'normal' => OutputInterface::VERBOSITY_NORMAL,
            'verbose' => OutputInterface::VERBOSITY_VERBOSE,
            'very verbose' => OutputInterface::VERBOSITY_VERY_VERBOSE,
            'debug' => OutputInterface::VERBOSITY_DEBUG,
        ];

        foreach ($verbosityLevels as $level => $verbosity) {
            yield "database password - {$level}" => [
                new RuntimeException(
                    'Database password: FakePassword123!',
                ),
                [
                    'Database password',
                    'FakePassword123!',
                ],
                $verbosity,
            ];

            yield "API token - {$level}" => [
                new RuntimeException(
                    'API token: fake-api-token-123456',
                ),
                [
                    'API token',
                    'fake-api-token-123456',
                ],
                $verbosity,
            ];

            yield "authorization header - {$level}" => [
                new RuntimeException(
                    'Authorization: Bearer fake-access-token',
                ),
                [
                    'Authorization',
                    'Bearer',
                    'fake-access-token',
                ],
                $verbosity,
            ];

            yield "database connection string - {$level}" => [
                new RuntimeException(
                    'mysql://admin:fake-password@database.internal:3306/weather',
                ),
                [
                    'mysql://',
                    'admin',
                    'fake-password',
                    'database.internal',
                    '3306',
                ],
                $verbosity,
            ];

            yield "Linux filesystem path - {$level}" => [
                new RuntimeException(
                    'Cannot read /var/www/nomad-relay/config/secrets.php',
                ),
                [
                    '/var/www/',
                    'nomad-relay',
                    'secrets.php',
                ],
                $verbosity,
            ];

            yield "Windows filesystem path - {$level}" => [
                new RuntimeException(
                    'Cannot read C:\\Users\\Developer\\AppData\\Local\\secrets.ini',
                ),
                [
                    'C:\\Users\\',
                    'Developer',
                    'AppData',
                    'secrets.ini',
                ],
                $verbosity,
            ];

            yield "internal network address - {$level}" => [
                new RuntimeException(
                    'Connection refused at 192.168.1.150:8080',
                ),
                [
                    'Connection refused',
                    '192.168.1.150',
                    '8080',
                ],
                $verbosity,
            ];

            yield "environment variable - {$level}" => [
                new RuntimeException(
                    'DATABASE_PASSWORD=fake-environment-secret',
                ),
                [
                    'DATABASE_PASSWORD',
                    'fake-environment-secret',
                ],
                $verbosity,
            ];

            yield "sensitive URL parameters - {$level}" => [
                new RuntimeException(
                    'https://example.com/weather?token=fake-query-token',
                ),
                [
                    'example.com',
                    'token=',
                    'fake-query-token',
                ],
                $verbosity,
            ];

            yield "nested exception - {$level}" => [
                new RuntimeException(
                    message: 'Internal service initialization failed.',
                    previous: new LogicException(
                        'Private API key: fake-nested-key',
                    ),
                ),
                [
                    'Internal service initialization failed.',
                    'Private API key',
                    'fake-nested-key',
                    LogicException::class,
                ],
                $verbosity,
            ];

            yield "multiple nested exceptions - {$level}" => [
                new RuntimeException(
                    message: 'Internal diagnostic failure.',
                    previous: new LogicException(
                        message: 'Private database configuration.',
                        previous: new InvalidArgumentException(
                            'Password: fake-deep-secret',
                        ),
                    ),
                ),
                [
                    'Internal diagnostic failure.',
                    'Private database configuration.',
                    'Password',
                    'fake-deep-secret',
                    LogicException::class,
                    InvalidArgumentException::class,
                ],
                $verbosity,
            ];

            yield "PHP type error - {$level}" => [
                new TypeError(
                    'InternalService::connect() received fake-private-value',
                ),
                [
                    'InternalService',
                    'connect()',
                    'fake-private-value',
                ],
                $verbosity,
            ];
        }
    }
}
