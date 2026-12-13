<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Http\Middleware;

use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Http\MiddlewareRequestHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Stringable;

#[CoversClass(RequestIdMiddleware::class)]
#[CoversClass(ErrorMiddleware::class)]
#[CoversClass(MiddlewareRequestHandler::class)]
final class RequestIdMiddlewareIntegrationTest extends TestCase
{
    public function testCorrelatesErrorResponseWithLoggedFailure(): void
    {
        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');
        $cause = new RuntimeException('Unexpected handler failure.');

        $handler = $this->createStub(RequestHandlerInterface::class);

        $handler
            ->method('handle')
            ->willThrowException($cause);

        $loggedContext = [];

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->willReturnCallback(
                static function (
                    string|Stringable $message,
                    array $context,
                ) use (&$loggedContext): void {
                    $loggedContext = $context;
                },
            );

        $pipeline = new MiddlewareRequestHandler(
            new RequestIdMiddleware(),
            new MiddlewareRequestHandler(
                new ErrorMiddleware($factory, $logger),
                $handler,
            ),
        );

        $response = $pipeline->handle($request);

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertSame(500, $response->getStatusCode());

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $requestId,
        );

        $this->assertSame([
            'exception' => $cause,
            'request_id' => $requestId,
        ], $loggedContext);

        $this->assertSame(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );
    }
}
