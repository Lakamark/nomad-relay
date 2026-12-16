<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support\Trait;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

/**
 * Provides reusable assertions for PSR-7 HTTP responses.
 *
 * Simplifies the validation of response status codes, body contents,
 * and JSON content types through consistent assertion methods.
 *
 * @phpstan-require-extends TestCase
 */
trait HttpAssertionTrait
{
    /**
     * Asserts that an HTTP response matches the expected status and body.
     *
     * Performs strict comparisons of the HTTP status code and the
     * string representation of the response body.
     *
     * Does not validate response headers or interpret the body contents.
     *
     * @param ResponseInterface $response HTTP response to inspect.
     * @param int $statusCode Expected HTTP status code.
     * @param string $body Expected response body.
     *
     * @return void
     */
    protected function assertHttpResponse(
        ResponseInterface $response,
        int $statusCode,
        string $body,
    ): void {
        $this->assertSame(
            $statusCode,
            $response->getStatusCode(),
        );

        $this->assertSame(
            $body,
            (string) $response->getBody(),
        );
    }

    /**
     * Asserts that an HTTP response matches the expected JSON response.
     *
     * Validates the HTTP status code, exact body contents, and
     * the Content-Type header.
     *
     * The Content-Type header must be exactly "application/json".
     *
     * This assertion performs a strict string comparison and does not
     * decode JSON, validate its syntax, or compare its semantic structure.
     *
     * @param ResponseInterface $response HTTP response to inspect.
     * @param int $statusCode Expected HTTP status code.
     * @param string $body Expected JSON response body.
     *
     * @return void
     */
    protected function assertJsonResponse(
        ResponseInterface $response,
        int $statusCode,
        string $body,
    ): void {
        $this->assertHttpResponse(
            $response,
            $statusCode,
            $body,
        );

        $this->assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );
    }
}
