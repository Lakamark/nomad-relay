<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Testing;

use JsonException;
use NomadRelay\Toolkit\Testing\ModuleTestApplication;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\GreetingModule;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests JSON encoding, HTTP convenience methods,
 * header overrides and invalid payloads.
 */
final class ModuleTestJsonRequestTest extends TestBase
{
    /**
     * Verifies that JSON requests encode their payload and
     * automatically provide the appropriate HTTP headers.
     */
    public function testDispatchesJsonRequest(): void
    {
        $application = $this->createGreetingApplication();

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
                "method": "POST",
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
     */
    public function testPreservesCustomJsonRequestHeaders(): void
    {
        $application = $this->createGreetingApplication();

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
                "method": "POST",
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
        $application = $this->createGreetingApplication();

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
                "method": "POST",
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
        $application = $this->createGreetingApplication();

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
     * Verifies that JSON convenience methods preserve the HTTP
     * method, payload and custom headers.
     */
    #[DataProvider('jsonMethodProvider')]
    public function testDispatchesJsonConvenienceMethods(
        string $shortcut,
        string $expectedMethod,
    ): void {
        $application = $this->createGreetingApplication();

        $response = $application->{$shortcut}(
            uri: '/api/greeting/json',
            data: [
                'location' => 'Montréal',
                'active' => true,
            ],
            headers: [
                'X-Client-Name' => 'NomadeHome',
            ],
        );

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            json_encode(
                [
                    'method' => $expectedMethod,
                    'data' => [
                        'location' => 'Montréal',
                        'active' => true,
                    ],
                    'contentType' => 'application/json',
                    'accept' => 'application/json',
                    'client' => 'NomadeHome',
                ],
                JSON_THROW_ON_ERROR,
            ),
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that JSON convenience methods preserve query
     * parameters alongside the encoded request payload.
     */
    #[DataProvider('jsonMethodProvider')]
    public function testJsonMethodsForwardQueryParameters(
        string $shortcut,
        string $expectedMethod,
    ): void {
        $application = $this->createGreetingApplication();

        $response = $application->{$shortcut}(
            uri: '/api/greeting/composition',
            data: [
                'active' => true,
            ],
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
                    'content' => '{"active":true}',
                ],
                JSON_THROW_ON_ERROR,
            ),
            (string) $response->getBody(),
        );
    }

    /**
     * Provides JSON convenience methods and their expected HTTP verbs.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function jsonMethodProvider(): iterable
    {
        yield 'POST JSON request' => ['postJson', 'POST'];
        yield 'PUT JSON request' => ['putJson', 'PUT'];
        yield 'PATCH JSON request' => ['patchJson', 'PATCH'];
        yield 'DELETE JSON request' => ['deleteJson', 'DELETE'];
    }

    /**
     * Creates an isolated application with the greeting module enabled.
     */
    private function createGreetingApplication(): ModuleTestApplication
    {
        return ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );
    }
}
