<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support\Trait;

use NomadRelay\Http\Middleware\RequestIdMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

/**
 * Provides reusable assertions for NomadRelay applications.
 *
 * Supports the validation of request identifiers and their
 * propagation through HTTP responses.
 *
 * @phpstan-require-extends TestCase
 */
trait ApplicationAssertionTrait
{
    /**
     * Asserts that a request identifier has the expected format.
     *
     * A valid request identifier consists of exactly 32
     * lowercase hexadecimal characters.
     *
     * @param string $requestId Request identifier to validate.
     *
     * @return void
     */
    protected function assertValidRequestId(string $requestId): void
    {
        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $requestId,
        );
    }

    /**
     * Asserts that an HTTP response contains a valid request identifier.
     *
     * Retrieves the identifier from the response header defined by
     * the request identifier middleware and validates its format.
     *
     * @param ResponseInterface $response HTTP response to inspect.
     *
     * @return void
     */
    protected function assertResponseHasRequestId(
        ResponseInterface $response,
    ): void {
        $this->assertValidRequestId(
            $response->getHeaderLine(RequestIdMiddleware::HEADER),
        );
    }

    /**
     * Asserts that an HTTP response does not contain a request identifier.
     *
     * Verifies that the request identifier header is entirely absent,
     * rather than present with an empty value.
     *
     * @param ResponseInterface $response HTTP response to inspect.
     *
     * @return void
     */
    protected function assertResponseHasNoRequestId(
        ResponseInterface $response,
    ): void {
        $this->assertFalse(
            $response->hasHeader(RequestIdMiddleware::HEADER),
        );
    }
}
