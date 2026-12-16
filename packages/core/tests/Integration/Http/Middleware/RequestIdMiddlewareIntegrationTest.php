<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Http\Middleware;

use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Http\MiddlewareRequestHandler;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ApplicationAssertionTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Stringable;

#[CoversClass(RequestIdMiddleware::class)]
#[CoversClass(ErrorMiddleware::class)]
#[CoversClass(MiddlewareRequestHandler::class)]
final class RequestIdMiddlewareIntegrationTest extends TestBase
{
    use ApplicationAssertionTrait;
    use HttpAssertionTrait;

    public function testCorrelatesErrorResponseWithLoggedFailure(): void
    {
        $request = $this->tools->createRequest('GET', '/');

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
                new ErrorMiddleware(
                    $this->tools->httpFactory(),
                    $logger,
                ),
                $handler,
            ),
        );

        $response = $pipeline->handle($request);

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertHttpResponse(
            $response,
            500,
            '{"error":"Internal server error"}',
        );

        $this->assertValidRequestId($requestId);

        $this->assertSame([
            'exception' => $cause,
            'request_id' => $requestId,
        ], $loggedContext);
    }
}
