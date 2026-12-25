<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Testing;

use NomadRelay\Toolkit\Tests\Support\TestBase;
use NomadRelay\Toolkit\Tests\Support\Trait\ModuleTestingTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests query parameter merging, normalization and isolation through the Core pipeline.
 */
final class ModuleTestQueryParametersTest extends TestBase
{
    use ModuleTestingTrait;

    /**
     * Verifies that query parameters embedded in the request URI
     * reach the module handler.
     */
    public function testPreservesQueryParametersFromUri(): void
    {
        $application = $this->createGreetingApplication();

        $response = $application->get(
            '/api/greeting/query?location=Montreal&unit=celsius',
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "query": {
                    "location": "Montreal",
                    "unit": "celsius"
                }
            }
            JSON,
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that explicitly supplied query parameters
     * reach the module handler through the HTTP pipeline.
     */
    public function testForwardsExplicitQueryParameters(): void
    {
        $application = $this->createGreetingApplication();

        $response = $application->get(
            uri: '/api/greeting/query',
            query: [
                'location' => 'Montréal',
                'unit' => 'celsius',
            ],
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "query": {
                    "location": "Montréal",
                    "unit": "celsius"
                }
            }
            JSON,
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that query parameters do not persist
     * between consecutive HTTP requests.
     */
    public function testIsolatesQueryParametersBetweenRequests(): void
    {
        $application = $this->createGreetingApplication();

        $first = $application->get(
            uri: '/api/greeting/query',
            query: [
                'location' => 'Montreal',
            ],
        );

        $second = $application->get('/api/greeting/query');

        $this->assertSame(200, $first->getStatusCode());
        $this->assertSame(200, $second->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"query":{"location":"Montreal"}}',
            (string) $first->getBody(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"query":[]}',
            (string) $second->getBody(),
        );
    }

    /**
     * Verifies query parameter merging, encoding and normalization.
     *
     * @param array<string, mixed> $query Additional query parameters.
     * @param array<string, mixed> $expected Expected query parameters.
     */
    #[DataProvider('queryParameterProvider')]
    public function testNormalizesQueryParameters(
        string $uri,
        array $query,
        array $expected,
    ): void {
        $application = $this->createGreetingApplication();

        $response = $application->get(
            uri: $uri,
            query: $query,
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            json_encode(
                ['query' => $expected],
                JSON_THROW_ON_ERROR,
            ),
            (string) $response->getBody(),
        );
    }

    /**
     * Provides query parameters covering common HTTP use cases.
     *
     * @return iterable<string, array{
     *     string,
     *     array<string, mixed>,
     *     array<string, mixed>
     * }>
     */
    public static function queryParameterProvider(): iterable
    {
        yield 'preserve existing parameters' => [
            '/api/greeting/query?unit=celsius',
            ['location' => 'Montreal'],
            [
                'unit' => 'celsius',
                'location' => 'Montreal',
            ],
        ];

        yield 'override existing parameters' => [
            '/api/greeting/query?unit=fahrenheit',
            ['unit' => 'celsius'],
            ['unit' => 'celsius'],
        ];

        yield 'UTF-8 characters' => [
            '/api/greeting/query',
            ['location' => 'Québec'],
            ['location' => 'Québec'],
        ];

        yield 'reserved characters' => [
            '/api/greeting/query',
            ['search' => 'PHP & Symfony + 100%'],
            ['search' => 'PHP & Symfony + 100%'],
        ];

        yield 'nested parameters' => [
            '/api/greeting/query',
            [
                'filter' => [
                    'location' => 'Montréal',
                    'unit' => 'celsius',
                ],
            ],
            [
                'filter' => [
                    'location' => 'Montréal',
                    'unit' => 'celsius',
                ],
            ],
        ];

        yield 'list parameters' => [
            '/api/greeting/query',
            ['modules' => ['weather', 'clock']],
            ['modules' => ['weather', 'clock']],
        ];

        yield 'integer normalization' => [
            '/api/greeting/query',
            ['page' => 2, 'limit' => 25],
            ['page' => '2', 'limit' => '25'],
        ];

        yield 'zero value' => [
            '/api/greeting/query',
            ['offset' => 0],
            ['offset' => '0'],
        ];

        yield 'boolean normalization' => [
            '/api/greeting/query',
            ['enabled' => true, 'disabled' => false],
            ['enabled' => '1', 'disabled' => '0'],
        ];

        yield 'empty string' => [
            '/api/greeting/query',
            ['search' => ''],
            ['search' => ''],
        ];

        yield 'replace nested parameters at the top level' => [
            '/api/greeting/query?filter[unit]=celsius',
            [
                'filter' => [
                    'location' => 'Montréal',
                ],
            ],
            [
                'filter' => [
                    'location' => 'Montréal',
                ],
            ],
        ];
    }
}
