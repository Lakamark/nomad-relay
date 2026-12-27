<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Bootstrap;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

/**
 * Demonstrates how to test HTTP requests directly against
 * a NomadRelay application without running a web server.
 *
 * An empty module configuration keeps these examples independent
 * of the application's registered modules.
 */
final class HttpApplicationTest extends TestCase
{
    /**
     * Verify that an unknown route returns an HTTP 404 response.
     */
    public function testUnknownRouteReturnsNotFound(): void
    {
        // Arrange
        $bootstrap = new Bootstrap([]);
        $application = $bootstrap->runtime->application;

        $request = new ServerRequest('GET', '/example/missing');

        // Act
        $response = $application->handle($request);

        // Assert
        $this->assertSame(404, $response->getStatusCode());
    }

    /**
     * Verify that an unknown route returns a JSON error response.
     */
    public function testUnknownRouteReturnsJsonError(): void
    {
        $bootstrap = new Bootstrap([]);
        $application = $bootstrap->runtime->application;

        $request = new ServerRequest('GET', '/example/missing');
        $response = $application->handle($request);

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type')
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Not found"}',
            (string) $response->getBody()
        );
    }
}
