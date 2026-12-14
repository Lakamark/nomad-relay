<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support\Trait;

use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\MiddlewareInterface;

/**
 * Provides reusable PSR-15 middleware mocks.
 *
 * Simplifies the creation of middleware mocks with predefined
 * execution expectations for HTTP pipeline testing.
 *
 * @phpstan-require-extends TestCase
 */
trait MiddlewareMockTrait
{
    /**
     * Creates a middleware that must never be executed.
     *
     * Configures the middleware mock to expect no calls to its
     * process() method during test execution.
     *
     * Useful for testing pipeline short-circuiting, early validation
     * failures, and middleware that must not be reached.
     *
     * @return MiddlewareInterface Configured middleware mock.
     *
     * @throws Exception If the middleware mock cannot be created.
     */
    protected function createUnusedMiddleware(): MiddlewareInterface
    {
        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware
            ->expects($this->never())
            ->method('process');

        return $middleware;
    }
}
