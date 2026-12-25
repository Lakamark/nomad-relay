<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Testing;

use NomadRelay\Toolkit\Testing\ModuleTestApplication;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\GreetingModule;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests HTTP methods, headers and raw request bodies through the Core pipeline.
 */
final class ModuleTestRequestTest extends TestBase
{
    /**
     * Verifies that a request can be dispatched using
     * an explicitly supplied HTTP method.
     */
    public function testDispatchesRequestUsingExplicitHttpMethod(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->request('GET', '/api/greeting');

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"message":"Hello NomadRelay!"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that an unsupported HTTP method produces
     * the standard Core method-not-allowed response.
     */
    public function testReturnsMethodNotAllowedForUnsupportedMethod(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->request('POST', '/api/greeting');

        $this->assertSame(405, $response->getStatusCode());

        $this->assertStringContainsString(
            'GET',
            $response->getHeaderLine('Allow'),
        );
    }

    /**
     * Verifies that custom HTTP headers reach the module handler
     * through the complete application pipeline.
     */
    public function testForwardsCustomRequestHeaders(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->request(
            method: 'GET',
            uri: '/api/greeting/headers',
            headers: [
                'X-Client-Name' => 'NomadeHome',
                'Accept-Language' => 'fr-CA',
            ],
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"client":"NomadeHome","language":"fr-CA"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that multiple values for the same HTTP header
     * reach the module handler.
     */
    public function testForwardsMultipleHeaderValues(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->request(
            method: 'GET',
            uri: '/api/greeting/features',
            headers: [
                'X-Features' => ['weather', 'clock'],
            ],
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"features":["weather","clock"]}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that custom headers do not persist
     * across consecutive HTTP requests.
     */
    public function testIsolatesHeadersBetweenRequests(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $first = $application->request(
            method: 'GET',
            uri: '/api/greeting/features',
            headers: [
                'X-Features' => 'weather',
            ],
        );

        $second = $application->get('/api/greeting/features');

        $this->assertSame(200, $first->getStatusCode());
        $this->assertSame(200, $second->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"features":["weather"]}',
            (string) $first->getBody(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"features":[]}',
            (string) $second->getBody(),
        );
    }

    /**
     * Verifies that raw request content reaches the module
     * handler without modification.
     */
    public function testForwardsRawRequestBody(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->request(
            method: 'POST',
            uri: '/api/greeting/echo',
            headers: [
                'Content-Type' => 'text/plain',
            ],
            body: 'Hello NomadRelay!',
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"content":"Hello NomadRelay!","type":"text/plain"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that request bodies do not persist between
     * consecutive requests to the same application.
     */
    public function testIsolatesRequestBodiesBetweenRequests(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $first = $application->request(
            method: 'POST',
            uri: '/api/greeting/echo',
            body: 'First request',
        );

        $second = $application->request(
            method: 'POST',
            uri: '/api/greeting/echo',
        );

        $this->assertSame(200, $first->getStatusCode());
        $this->assertSame(200, $second->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"content":"First request","type":null}',
            (string) $first->getBody(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"content":"","type":null}',
            (string) $second->getBody(),
        );
    }

    /**
     * Verifies that the GET convenience method forwards
     * custom HTTP headers to the application.
     */
    public function testGetForwardsCustomHeaders(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->get(
            uri: '/api/greeting/headers',
            headers: [
                'X-Client-Name' => 'NomadeHome',
                'Accept-Language' => 'fr-CA',
            ],
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"client":"NomadeHome","language":"fr-CA"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that raw request bodies preserve their original
     * content across different input values.
     */
    #[DataProvider('rawRequestBodyProvider')]
    public function testPreservesRawRequestBody(string $body): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->request(
            method: 'POST',
            uri: '/api/greeting/echo',
            headers: [
                'Content-Type' => 'text/plain',
            ],
            body: $body,
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            json_encode(
                [
                    'content' => $body,
                    'type' => 'text/plain',
                ],
                JSON_THROW_ON_ERROR,
            ),
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that query parameters embedded in the request URI
     * reach the module handler.
     */
    public function testPreservesQueryParametersFromUri(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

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
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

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
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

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
     * Verifies that HTTP convenience methods preserve the request
     * method, headers and raw body.
     */
    #[DataProvider('httpMethodProvider')]
    public function testDispatchesHttpConvenienceMethods(
        string $shortcut,
        string $expectedMethod,
    ): void {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->{$shortcut}(
            uri: '/api/greeting/methods',
            headers: [
                'X-Client-Name' => 'NomadeHome',
            ],
            body: 'Hello NomadRelay!',
        );

        $this->assertInstanceOf(ResponseInterface::class, $response);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            json_encode(
                [
                    'method' => $expectedMethod,
                    'content' => 'Hello NomadRelay!',
                    'client' => 'NomadeHome',
                ],
                JSON_THROW_ON_ERROR,
            ),
            (string) $response->getBody(),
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
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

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
     * Verifies that HTTP convenience methods preserve query
     * parameters alongside raw request content.
     */
    #[DataProvider('httpMethodProvider')]
    public function testHttpMethodsForwardQueryParameters(
        string $shortcut,
        string $expectedMethod,
    ): void {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->{$shortcut}(
            uri: '/api/greeting/composition',
            body: 'Hello NomadRelay!',
            query: [
                'location' => 'Montréal',
                'page' => 2,
            ],
        );

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            json_encode(
                [
                    'method' => $expectedMethod,
                    'query' => [
                        'location' => 'Montréal',
                        'page' => '2',
                    ],
                    'content' => 'Hello NomadRelay!',
                ],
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

    /**
     * Provides HTTP convenience methods and their expected verbs.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function httpMethodProvider(): iterable
    {
        yield 'POST request' => ['post', 'POST'];
        yield 'PUT request' => ['put', 'PUT'];
        yield 'PATCH request' => ['patch', 'PATCH'];
        yield 'DELETE request' => ['delete', 'DELETE'];
    }

    /**
     * Provides raw request bodies covering common edge cases.
     *
     * @return iterable<string, array{string}>
     */
    public static function rawRequestBodyProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'zero string' => ['0'];
        yield 'whitespace' => ['   '];
        yield 'multiline content' => ["Hello\nNomadRelay"];
        yield 'UTF-8 content' => ['Bonjour Montréal!'];
        yield 'XML content' => ['<message>Hello</message>'];
    }
}
