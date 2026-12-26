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
use stdClass;

/**
 * Tests result types, collection structure and validation order.
 */
#[CoversClass(DiagnosticReport::class)]
final class DiagnosticReportValidationTest extends TestCase
{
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
