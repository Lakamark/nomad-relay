<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Console\Command\BuiltIn;

use InvalidArgumentException;
use LogicException;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use NomadRelay\Toolkit\Testing\Diagnostic\FakeDiagnostic;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use TypeError;

/**
 * Verifies that diagnostic execution failures do not expose
 * sensitive exception details at any tested verbosity level.
 */
final class DiagnosticRunCommandConfidentialityTest extends TestBase
{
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
