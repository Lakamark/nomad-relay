<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Http\Middleware;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\ModuleLoadException;
use NomadRelay\Http\Middleware\ErrorMiddleware;
use NomadRelay\Http\Middleware\KernelBootMiddleware;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Http\MiddlewareRequestHandler;
use NomadRelay\Kernel;
use NomadRelay\Kernel\KernelState;
use NomadRelay\Modules\ModuleLoader;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Stringable;

#[CoversClass(KernelBootMiddleware::class)]
#[CoversClass(ErrorMiddleware::class)]
#[CoversClass(RequestIdMiddleware::class)]
#[CoversClass(MiddlewareRequestHandler::class)]
#[CoversClass(Kernel::class)]
#[CoversClass(ModuleLoader::class)]
final class KernelBootMiddlewareIntegrationTest extends TestCase
{
    public function testConvertsKernelBootFailureIntoErrorResponse(): void
    {
        $cause = new RuntimeException('Module loading failed.');

        $module = $this->createMock(ModuleInterface::class);

        $module
            ->expects($this->once())
            ->method('load')
            ->willThrowException($cause);

        $kernel = new Kernel(new ModuleLoader([$module]));

        $factory = new Psr17Factory();

        $request = $factory->createServerRequest('GET', '/');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->never())
            ->method('handle');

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
                new MiddlewareRequestHandler(
                    new KernelBootMiddleware($kernel),
                    $handler,
                ),
            ),
        );

        $response = $pipeline->handle($request);

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertSame(500, $response->getStatusCode());

        $this->assertSame(
            '{"error":"Internal server error"}',
            (string) $response->getBody(),
        );

        $this->assertSame(KernelState::Failed, $kernel->state());

        $this->assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\z/',
            $requestId,
        );

        $this->assertSame(
            $requestId,
            $loggedContext['request_id'],
        );

        $exception = $loggedContext['exception'];

        $this->assertInstanceOf(
            ModuleLoadException::class,
            $exception,
        );

        $this->assertSame($cause, $exception->getPrevious());
    }
}
