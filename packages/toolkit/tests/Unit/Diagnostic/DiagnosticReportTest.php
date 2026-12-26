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
use ReflectionClass;
use stdClass;

/**
 * Tests diagnostic report immutability, emptiness and result counts.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportTest extends TestCase
{
    /**
     * Verifies that modifying an external PHP reference after
     * construction cannot alter the original diagnostic report.
     */
    public function testDetachesExternalResultReferences(): void
    {
        $original = DiagnosticResultFixture::configurationValid();
        $replacement = DiagnosticResultFixture::serviceUnavailable();

        $external = $original;

        $report = new DiagnosticReport([&$external]);

        $external = $replacement;

        $this->assertSame([$original], $report->results);
        $this->assertSame($original, $report->results[0]);
        $this->assertNotSame($replacement, $report->results[0]);
        $this->assertFalse($report->hasErrors());
        $this->assertCount(1, $report);
    }

    /**
     * Verifies that report properties cannot be reassigned
     * and that the report cannot be extended.
     */
    public function testReportIsFinalAndReadonly(): void
    {
        $reflection = new ReflectionClass(DiagnosticReport::class);

        $this->assertTrue($reflection->isFinal());
        $this->assertTrue($reflection->isReadOnly());
    }

    /**
     * Verifies that report emptiness depends exclusively
     * on the presence of diagnostic results.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportEmptinessProvider')]
    public function testDeterminesWhetherReportIsEmpty(
        array $results,
        bool $expected,
    ): void {
        $report = new DiagnosticReport($results);

        $this->assertSame($expected, $report->isEmpty());
    }

    /**
     * Verifies that both native and explicit counting return
     * the total number of results, including duplicate instances.
     *
     * @param list<DiagnosticResult> $results
     */
    #[DataProvider('reportCountProvider')]
    public function testCountsDiagnosticResults(
        array $results,
        int $expectedCount,
    ): void {
        $report = new DiagnosticReport($results);

        $this->assertSame($expectedCount, count($report));
        $this->assertSame($expectedCount, $report->count());
    }

    /**
     * Verifies that invalid diagnostic results are rejected
     * during report construction.
     *
     * @param list<mixed> $results
     */
    #[DataProvider('invalidDiagnosticResultsProvider')]
    public function testRejectsInvalidDiagnosticResults(
        array $results,
    ): void {
        $this->expectException(InvalidDiagnosticResultException::class);

        // @phpstan-ignore argument.type (Intentionally testing invalid results.)
        new DiagnosticReport($results);
    }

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
     * Verifies that diagnostic reports reject collections
     * that are not zero-based sequential lists.
     *
     * @param array<array-key, DiagnosticResult> $results
     */
    #[DataProvider('invalidDiagnosticResultCollectionProvider')]
    public function testRejectsInvalidDiagnosticResultCollection(
        array $results,
    ): void {
        $this->expectException(
            InvalidDiagnosticResultCollectionException::class,
        );

        // @phpstan-ignore argument.type (Intentionally testing invalid collection keys.)
        new DiagnosticReport($results);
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
     * Verifies that invalid collection structure takes precedence
     * over invalid diagnostic result values.
     *
     * @param array<array-key, mixed> $results
     */
    #[DataProvider('invalidCollectionAndResultsProvider')]
    public function testValidatesCollectionStructureBeforeResults(
        array $results,
    ): void {
        $this->expectException(
            InvalidDiagnosticResultCollectionException::class,
        );

        // @phpstan-ignore argument.type (Intentionally testing multiple validation failures.)
        new DiagnosticReport($results);
    }

    /**
     * Provides empty and populated diagnostic reports
     * covering every supported severity.
     *
     * @return iterable<string, array{list<DiagnosticResult>, bool}>
     */
    public static function reportEmptinessProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

        yield 'empty report' => [
            [],
            true,
        ];

        yield 'single success' => [
            [$success],
            false,
        ];

        yield 'single information' => [
            [$info],
            false,
        ];

        yield 'single warning' => [
            [$warning],
            false,
        ];

        yield 'single error' => [
            [$error],
            false,
        ];

        yield 'mixed severity levels' => [
            [$success, $info, $warning, $error],
            false,
        ];

        yield 'repeated result instances' => [
            [$warning, $warning],
            false,
        ];
    }

    /**
     * Provides diagnostic collections with different sizes,
     * severity levels and repeated result instances.
     *
     * @return iterable<string, array{list<DiagnosticResult>, int}>
     */
    public static function reportCountProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $info = DiagnosticResultFixture::cacheEnabled();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

        yield 'empty report' => [
            [],
            0,
        ];

        yield 'single result' => [
            [$success],
            1,
        ];

        yield 'two different results' => [
            [$info, $warning],
            2,
        ];

        yield 'all severity levels' => [
            [$success, $info, $warning, $error],
            4,
        ];

        yield 'repeated identical instances' => [
            [$warning, $warning, $warning],
            3,
        ];

        yield 'mixed results with duplicates' => [
            [$success, $error, $warning, $error, $success],
            5,
        ];
    }

    /**
     * Provides invalid diagnostic results and collections
     * containing a mixture of valid and invalid values.
     *
     * @return iterable<string, array{list<mixed>}>
     */
    public static function invalidDiagnosticResultsProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $warning = DiagnosticResultFixture::cacheExpired();

        yield 'null result' => [
            [null],
        ];

        yield 'string result' => [
            ['invalid'],
        ];

        yield 'empty string result' => [
            [''],
        ];

        yield 'integer result' => [
            [123],
        ];

        yield 'float result' => [
            [1.5],
        ];

        yield 'boolean true result' => [
            [true],
        ];

        yield 'boolean false result' => [
            [false],
        ];

        yield 'empty array result' => [
            [[]],
        ];

        yield 'nested diagnostic results' => [
            [[$success, $warning]],
        ];

        yield 'unrelated object' => [
            [new stdClass()],
        ];

        yield 'diagnostic report instead of result' => [
            [new DiagnosticReport([$success])],
        ];

        yield 'invalid first result' => [
            [null, $success, $warning],
        ];

        yield 'invalid intermediate result' => [
            [$success, 'invalid', $warning],
        ];

        yield 'invalid last result' => [
            [$success, $warning, 123],
        ];

        yield 'multiple invalid results' => [
            [null, false, 'invalid', new stdClass()],
        ];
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
     * Provides diagnostic collections with invalid keys
     * or non-sequential numeric indexes.
     *
     * @return iterable<string, array{
     *     array<array-key, DiagnosticResult>
     * }>
     */
    public static function invalidDiagnosticResultCollectionProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $warning = DiagnosticResultFixture::cacheExpired();
        $error = DiagnosticResultFixture::serviceUnavailable();

        yield 'single associative key' => [
            ['weather' => $success],
        ];

        yield 'multiple associative keys' => [
            [
                'weather' => $success,
                'database' => $warning,
            ],
        ];

        yield 'numeric indexes starting at one' => [
            [1 => $success],
        ];

        yield 'negative numeric index' => [
            [-1 => $success],
        ];

        yield 'missing intermediate index' => [
            [
                0 => $success,
                2 => $warning,
            ],
        ];

        yield 'reversed numeric indexes' => [
            [
                1 => $success,
                0 => $warning,
            ],
        ];

        yield 'mixed numeric and associative keys' => [
            [
                0 => $success,
                'weather' => $warning,
            ],
        ];

        yield 'associative key between numeric indexes' => [
            [
                0 => $success,
                'database' => $warning,
                1 => $error,
            ],
        ];

        yield 'empty string key' => [
            ['' => $success],
        ];

        yield 'numeric string with leading zero' => [
            ['01' => $success],
        ];

        yield 'large numeric index gap' => [
            [
                0 => $success,
                1000 => $error,
            ],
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

    /**
     * Provides collections containing both invalid keys
     * and invalid diagnostic result values.
     *
     * @return iterable<string, array{array<array-key, mixed>}>
     */
    public static function invalidCollectionAndResultsProvider(): iterable
    {
        $success = DiagnosticResultFixture::configurationValid();
        $warning = DiagnosticResultFixture::cacheExpired();

        yield 'associative key with null result' => [
            ['weather' => null],
        ];

        yield 'associative key with string result' => [
            ['weather' => 'invalid'],
        ];

        yield 'negative index with integer result' => [
            [-1 => 123],
        ];

        yield 'non-zero starting index with invalid object' => [
            [1 => new stdClass()],
        ];

        yield 'missing index with invalid result' => [
            [
                0 => $success,
                2 => false,
            ],
        ];

        yield 'invalid result before associative key' => [
            [
                0 => null,
                'weather' => $success,
            ],
        ];

        yield 'invalid result before missing index' => [
            [
                0 => 'invalid',
                2 => $warning,
            ],
        ];

        yield 'valid results followed by invalid key and value' => [
            [
                0 => $success,
                1 => $warning,
                'database' => null,
            ],
        ];

        yield 'reversed indexes with invalid results' => [
            [
                1 => null,
                0 => false,
            ],
        ];

        yield 'multiple invalid keys and results' => [
            [
                'weather' => null,
                'database' => new stdClass(),
                'cache' => 'invalid',
            ],
        ];
    }
}
