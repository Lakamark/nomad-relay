<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ApplicationAssertionTrait;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerExceptionInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Stringable;

/**
 * Tests error handling behavior in applications built by the factory.
 */
#[CoversClass(ApplicationFactory::class)]
final class ApplicationErrorHandlingTest extends TestBase
{
    use ApplicationAssertionTrait;
    use ContainerMockTrait;
    use HttpAssertionTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testHandlesUnexpectedRouteFailure(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $route = $this->tools->createFailingRoute(
            name: 'application.failure',
            path: '/failure',
            cause: new RuntimeException('Unexpected route failure.'),
        );

        $application = $factory->create(
            registry: new ModuleRegistry(),
            applicationRoutes: [$route],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/failure'),
        );

        $this->assertJsonResponse($response, 500, '{"error":"Internal server error"}');

        $this->assertResponseHasRequestId($response);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testReportsDownstreamFailureWithRequestIdentifier(): void
    {
        $container = $this->createUnusedContainer();

        $cause = new RuntimeException('Unexpected route failure.');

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

        $factory = $this->tools->createApplicationFactory(
            $container,
            logger: $logger,
        );

        $route = $this->tools->createFailingRoute(
            name: 'application.failure',
            path: '/failure',
            cause: $cause,
        );

        $application = $factory->create(
            registry: new ModuleRegistry(),
            applicationRoutes: [$route],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/failure'),
        );

        $requestId = $response->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertSame(500, $response->getStatusCode());

        $this->assertValidRequestId($requestId);

        $this->assertSame(
            [
                'exception' => $cause,
                'request_id' => $requestId,
            ],
            $loggedContext,
        );
    }
}
