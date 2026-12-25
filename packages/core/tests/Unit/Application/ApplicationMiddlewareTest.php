<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Application;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\Http\StatefulHttpModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\ApplicationAssertionTrait;
use NomadRelay\Tests\Support\Trait\ContainerMockTrait;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Tests middleware behavior in applications built by the factory.
 */
#[CoversClass(ApplicationFactory::class)]
final class ApplicationMiddlewareTest extends TestBase
{
    use ApplicationAssertionTrait;
    use ContainerMockTrait;
    use HttpAssertionTrait;

    /**
     * @throws ContainerExceptionInterface
     */
    public function testSupportsCommunityMiddleware(): void
    {
        $container = $this->createUnusedContainer();

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ): ResponseInterface {
                    return $handler
                        ->handle($request)
                        ->withHeader('X-Community-Middleware', 'executed');
                },
            );

        $definition = $this->tools->createMiddlewareDefinition(
            'lakamark.custom',
            $middleware,
        );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(
            registry: new ModuleRegistry(),
            middlewares: [$definition],
        );

        $response = $application->handle(
            $this->tools->createRequest('GET', '/unknown'),
        );

        $this->assertSame(404, $response->getStatusCode());

        $this->assertSame(
            'executed',
            $response->getHeaderLine('X-Community-Middleware'),
        );

        $this->assertResponseHasRequestId($response);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testPreservesCommunityMiddlewareExecutionOrder(): void
    {
        $module = new StatefulHttpModule();

        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: 'lakamark.lifecycle',
                moduleClass: StatefulHttpModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        $container = $this->createSingleServiceContainer(
            StatefulHttpModule::class,
            $module,
        );

        $executionOrder = [];
        $loadCountAtMiddleware = null;
        $requestId = null;

        $first = $this->createMock(MiddlewareInterface::class);

        $first
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ) use (
                    &$executionOrder,
                    &$loadCountAtMiddleware,
                    &$requestId,
                    $module,
                ): ResponseInterface {
                    $executionOrder[] = 'first.before';

                    $loadCountAtMiddleware = $module->loadCount();

                    $requestId = $request->getAttribute(
                        RequestIdMiddleware::ATTRIBUTE,
                    );

                    $response = $handler->handle($request);

                    $executionOrder[] = 'first.after';

                    return $response;
                },
            );

        $second = $this->createMock(MiddlewareInterface::class);

        $second
            ->expects($this->once())
            ->method('process')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler,
                ) use (&$executionOrder): ResponseInterface {
                    $executionOrder[] = 'second.before';

                    $response = $handler->handle($request);

                    $executionOrder[] = 'second.after';

                    return $response;
                },
            );

        $factory = $this->tools->createApplicationFactory($container);

        $application = $factory->create(
            registry: $registry,
            middlewares: [
                $this->tools->createMiddlewareDefinition(
                    'lakamark.first',
                    $first,
                ),
                $this->tools->createMiddlewareDefinition(
                    'lakamark.second',
                    $second,
                ),
            ],
        );

        $this->assertSame(0, $module->loadCount());

        $response = $application->handle(
            $this->tools->createRequest('GET', '/api/lifecycle'),
        );

        $this->assertHttpResponse($response, 200, '1');
        $this->assertSame(1, $loadCountAtMiddleware);
        $this->assertIsString($requestId);
        $this->assertValidRequestId($requestId);

        $this->assertSame(
            [
                'first.before',
                'second.before',
                'second.after',
                'first.after',
            ],
            $executionOrder,
        );
    }
}
