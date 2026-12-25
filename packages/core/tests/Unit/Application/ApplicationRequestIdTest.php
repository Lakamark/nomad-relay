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
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Tests request identifier behavior in applications built by the factory.
 */
#[CoversClass(ApplicationFactory::class)]
final class ApplicationRequestIdTest extends TestBase
{
    use ApplicationAssertionTrait;
    use ContainerMockTrait;
    use HttpAssertionTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGeneratesUniqueRequestIdentifiers(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(new ModuleRegistry());

        $firstResponse = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $secondResponse = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $firstRequestId = $firstResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $secondRequestId = $secondResponse->getHeaderLine(
            RequestIdMiddleware::HEADER,
        );

        $this->assertSame(404, $firstResponse->getStatusCode());
        $this->assertSame(404, $secondResponse->getStatusCode());

        $this->assertValidRequestId($firstRequestId);

        $this->assertValidRequestId($secondRequestId);

        $this->assertNotSame(
            $firstRequestId,
            $secondRequestId,
        );
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testHandlesRequestIdentifierFailure(): void
    {
        $container = $this->createUnusedContainer();

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(new ModuleRegistry());

        $request = $this->createMock(ServerRequestInterface::class);

        $request
            ->expects($this->once())
            ->method('withAttribute')
            ->willThrowException(
                new RuntimeException('Unable to assign request identifier.'),
            );

        $request
            ->expects($this->once())
            ->method('getAttribute')
            ->willReturn(null);

        $response = $application->handle($request);

        $this->assertJsonResponse($response, 500, '{"error":"Internal server error"}');

        $this->assertResponseHasNoRequestId($response);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testReportsRequestIdentifierFailureWithoutCorrelation(): void
    {
        $container = $this->createUnusedContainer();

        $cause = new RuntimeException(
            'Unable to assign request identifier.',
        );

        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('error')
            ->with(
                'Unexpected failure while handling an HTTP request.',
                [
                    'exception' => $cause,
                ],
            );

        $factory = $this->tools->createApplicationFactory(
            $container,
            logger: $logger,
        );

        $application = $factory->create(new ModuleRegistry());

        $request = $this->createMock(ServerRequestInterface::class);

        $request
            ->expects($this->once())
            ->method('withAttribute')
            ->willThrowException($cause);

        $request
            ->expects($this->once())
            ->method('getAttribute')
            ->willReturn(null);

        $response = $application->handle($request);

        $this->assertSame(500, $response->getStatusCode());

        $this->assertResponseHasNoRequestId($response);
    }
}
