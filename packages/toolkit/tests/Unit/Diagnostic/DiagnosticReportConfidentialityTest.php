<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Toolkit\Diagnostic\DiagnosticReport;
use NomadRelay\Toolkit\Exception\Diagnostic\InvalidDiagnosticResultException;
use NomadRelay\Toolkit\Exception\Diagnostic\InvalidDiagnosticResultCollectionException;
use NomadRelay\Toolkit\Tests\Fixtures\Diagnostic\DiagnosticResultFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests that exception messages omit sensitive result values and keys.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportConfidentialityTest extends TestCase
{
    /**
     * Verifies that invalid diagnostic results do not expose
     * sensitive values in exception messages.
     */
    #[DataProvider('sensitiveDiagnosticResultProvider')]
    public function testDoesNotExposeSensitiveDiagnosticValues(
        string $sensitiveValue,
    ): void {
        $success = DiagnosticResultFixture::configurationValid();

        try {
            // @phpstan-ignore argument.type (Intentionally testing sensitive invalid input.)
            new DiagnosticReport([$success, $sensitiveValue]);
        } catch (InvalidDiagnosticResultException $exception) {
            $this->assertStringNotContainsString(
                $sensitiveValue,
                $exception->getMessage(),
            );

            $this->assertSame(
                'Expected a DiagnosticResult at index 1, received string.',
                $exception->getMessage(),
            );

            return;
        }

        $this->fail('An invalid diagnostic result was accepted.');
    }

    /**
     * Verifies that sensitive collection keys are never exposed
     * in diagnostic result collection exception messages.
     */
    #[DataProvider('sensitiveCollectionKeyProvider')]
    public function testDoesNotExposeSensitiveCollectionKeys(
        string $sensitiveKey,
    ): void {
        $success = DiagnosticResultFixture::configurationValid();

        try {
            // @phpstan-ignore argument.type (Intentionally testing sensitive collection keys.)
            new DiagnosticReport([$sensitiveKey => $success]);
        } catch (InvalidDiagnosticResultCollectionException $exception) {
            $this->assertStringNotContainsString(
                $sensitiveKey,
                $exception->getMessage(),
            );

            $this->assertSame(
                'Diagnostic results must be provided as a zero-based sequential list.',
                $exception->getMessage(),
            );

            return;
        }

        $this->fail('An invalid diagnostic result collection was accepted.');
    }

    /**
     * Provides synthetic sensitive values that must never
     * appear in diagnostic exception messages.
     *
     * @return iterable<string, array{string}>
     */
    public static function sensitiveDiagnosticResultProvider(): iterable
    {
        yield 'password' => [
            'ExamplePassword-NotARealSecret!',
        ];

        yield 'API token' => [
            'example-api-token-123456789',
        ];

        yield 'bearer token' => [
            'Bearer example-access-token-123456789',
        ];

        yield 'database connection string' => [
            'mysql://example:fake-password@localhost:3306/weather',
        ];

        yield 'PostgreSQL connection string' => [
            'postgresql://example:fake-password@localhost:5432/weather',
        ];

        yield 'Redis connection string' => [
            'redis://:fake-password@localhost:6379/0',
        ];

        yield 'URL containing an API key' => [
            'https://example.invalid/weather?api_key=fake-secret-key',
        ];

        yield 'JSON credentials' => [
            '{"username":"example","password":"fake-password"}',
        ];

        yield 'environment variable containing a secret' => [
            'DATABASE_PASSWORD=fake-database-password',
        ];

        yield 'multiline sensitive configuration' => [
            "USERNAME=example\nPASSWORD=fake-password\nTOKEN=fake-token",
        ];
    }

    /**
     * Provides synthetic sensitive collection keys that must
     * never appear in exception messages.
     *
     * @return iterable<string, array{string}>
     */
    public static function sensitiveCollectionKeyProvider(): iterable
    {
        yield 'password as collection key' => [
            'ExamplePassword-NotARealSecret!',
        ];

        yield 'API token as collection key' => [
            'example-api-token-123456789',
        ];

        yield 'bearer token as collection key' => [
            'Bearer example-access-token-123456789',
        ];

        yield 'database connection string as collection key' => [
            'mysql://example:fake-password@localhost:3306/weather',
        ];

        yield 'internal service identifier' => [
            'internal.administration.credentials',
        ];

        yield 'private filesystem path' => [
            '/var/private/application/credentials.json',
        ];

        yield 'environment variable containing a secret' => [
            'DATABASE_PASSWORD=fake-database-password',
        ];

        yield 'URL containing an API key' => [
            'https://example.invalid/weather?api_key=fake-secret-key',
        ];

        yield 'JSON credentials as collection key' => [
            '{"username":"example","password":"fake-password"}',
        ];

        yield 'multiline sensitive collection key' => [
            "USERNAME=example\nPASSWORD=fake-password\nTOKEN=fake-token",
        ];
    }
}
