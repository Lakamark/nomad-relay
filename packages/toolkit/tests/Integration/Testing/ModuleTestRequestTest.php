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
