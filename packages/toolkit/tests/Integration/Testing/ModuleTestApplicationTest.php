<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Testing;

use JsonException;
use NomadRelay\Toolkit\Testing\ModuleTestApplication;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\Climate\ClimateModule;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\WeatherModule;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\WeatherService;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\GreetingModule;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests community modules through the Core HTTP pipeline.
 *
 * Uses manually implemented modules without requiring
 * code generation or an external HTTP server.
 */
final class ModuleTestApplicationTest extends TestBase
{
    /**
     * Verifies that a registered community module can handle
     * an HTTP GET request through the test application.
     */
    public function testHandlesGetRequestThroughCommunityModule(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->get('/api/greeting');

        $this->assertInstanceOf(ResponseInterface::class, $response);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"message":"Hello NomadRelay!"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that an unknown route returns the standard
     * Core HTTP 404 response.
     */
    public function testReturnsNotFoundForUnknownRoute(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->get('/api/unknown');

        $this->assertSame(404, $response->getStatusCode());

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Not found"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that application-defined services are available
     * to community modules through constructor injection.
     */
    public function testInjectsCustomServicesIntoCommunityModule(): void
    {
        $service = new WeatherService('Montreal');

        $application = ModuleTestApplication::create(
            modules: [
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => $service,
            ],
        );

        $response = $application->get('/api/weather');

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that applications using the same module maintain
     * independent service instances and configuration.
     */
    public function testIsolatesServicesBetweenApplications(): void
    {
        $montreal = ModuleTestApplication::create(
            modules: [
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Montreal'),
            ],
        );

        $quebec = ModuleTestApplication::create(
            modules: [
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Quebec'),
            ],
        );

        $montrealResponse = $montreal->get('/api/weather');
        $quebecResponse = $quebec->get('/api/weather');

        $this->assertSame(200, $montrealResponse->getStatusCode());
        $this->assertSame(200, $quebecResponse->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $montrealResponse->getBody(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Quebec"}',
            (string) $quebecResponse->getBody(),
        );

        $response = $montreal->get('/api/weather');

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that multiple community modules expose their
     * respective routes within the same application.
     */
    public function testHandlesRequestsAcrossMultipleModules(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Montreal'),
            ],
        );

        $greeting = $application->get('/api/greeting');
        $weather = $application->get('/api/weather');

        $this->assertSame(200, $greeting->getStatusCode());
        $this->assertSame(200, $weather->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"message":"Hello NomadRelay!"}',
            (string) $greeting->getBody(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $weather->getBody(),
        );
    }

    /**
     * Verifies that discovered controllers receive application-defined
     * dependencies through the Core container.
     */
    public function testHandlesRequestsThroughDiscoveredControllers(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.climate' => ClimateModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Quebec'),
            ],
        );

        $response = $application->get('/api/climate/forecast');

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Quebec"}',
            (string) $response->getBody(),
        );
    }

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
     * Verifies that JSON requests encode their payload and
     * automatically provide the appropriate HTTP headers.
     */
    public function testDispatchesJsonRequest(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->requestJson(
            method: 'POST',
            uri: '/api/greeting/json',
            data: [
                'location' => 'Montréal',
                'temperature' => -12,
                'active' => true,
            ],
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "data": {
                    "location": "Montréal",
                    "temperature": -12,
                    "active": true
                },
                "contentType": "application/json",
                "accept": "application/json",
                "client": null
            }
            JSON,
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that custom headers are preserved alongside
     * the default JSON headers.
     * @throws JsonException
     */
    public function testPreservesCustomJsonRequestHeaders(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->requestJson(
            method: 'POST',
            uri: '/api/greeting/json',
            data: ['active' => true],
            headers: [
                'X-Client-Name' => 'NomadeHome',
            ],
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "data": {"active": true},
                "contentType": "application/json",
                "accept": "application/json",
                "client": "NomadeHome"
            }
            JSON,
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that explicitly supplied headers override
     * JSON defaults regardless of header name casing.
     */
    public function testOverridesDefaultJsonHeadersCaseInsensitively(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->requestJson(
            method: 'POST',
            uri: '/api/greeting/json',
            data: ['active' => true],
            headers: [
                'content-type' => 'application/vnd.api+json',
                'accept' => 'application/problem+json',
            ],
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            <<<'JSON'
            {
                "data": {"active": true},
                "contentType": "application/vnd.api+json",
                "accept": "application/problem+json",
                "client": null
            }
            JSON,
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that invalid JSON payloads produce an encoding
     * exception before the request is dispatched.
     */
    public function testRejectsInvalidJsonPayload(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $this->expectException(JsonException::class);

        $application->requestJson(
            method: 'POST',
            uri: '/api/greeting/json',
            data: [
                'temperature' => NAN,
            ],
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
