<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Application;

use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Http\Middleware\RequestIdMiddleware;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

#[CoversNothing]
final class ControllerDiscoveryApplicationTest extends TestBase
{
    use HttpAssertionTrait;

    private const string MODULE_ID = 'lakamark.weather';

    public function testHandlesRequestThroughDiscoveredController(): void
    {
        $application = $this->createWeatherApplication();

        $request = $this->tools->createRequest(
            'GET',
            '/api/weather/history',
        );

        $response = $application->handle($request);

        $this->assertJsonResponse(
            $response,
            200,
            '{"location":"Montreal"}',
        );
    }

    public function testDoesNotExposeRoutesFromDisabledModule(): void
    {
        $application = $this->createWeatherApplication(
            enabled: false,
        );

        $request = $this->tools->createRequest(
            'GET',
            '/api/weather/history',
        );

        $response = $application->handle($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testDiscoveredRoutesCoexistWithApplicationRoutes(): void
    {
        $route = new RouteDefinition(
            name: 'application.status',
            path: '/api/status',
            methods: ['GET'],
            handler: static fn (Request $request): JsonResponse =>
            new JsonResponse(['status' => 'ok']),
        );

        $application = $this->createWeatherApplication(
            applicationRoutes: [$route],
        );

        $statusResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/status'),
        );

        $this->assertJsonResponse(
            $statusResponse,
            200,
            '{"status":"ok"}',
        );

        $forecastResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/weather/forecast'),
        );

        $this->assertJsonResponse(
            $forecastResponse,
            200,
            '[]',
        );
    }

    public function testAllowsDifferentMethodsOnDiscoveredRoutePath(): void
    {
        $route = new RouteDefinition(
            name: 'application.forecast.create',
            path: '/api/weather/forecast',
            methods: ['POST'],
            handler: static fn (Request $request): JsonResponse =>
            new JsonResponse(['created' => true], 201),
        );

        $application = $this->createWeatherApplication(
            applicationRoutes: [$route],
        );

        $getResponse = $application->handle(
            $this->tools->createRequest('GET', '/api/weather/forecast'),
        );

        $this->assertJsonResponse(
            $getResponse,
            200,
            '[]',
        );

        $postResponse = $application->handle(
            $this->tools->createRequest('POST', '/api/weather/forecast'),
        );

        $this->assertJsonResponse(
            $postResponse,
            201,
            '{"created":true}',
        );
    }

    public function testRejectsUnsupportedMethodOnDiscoveredRoute(): void
    {
        $application = $this->createWeatherApplication();

        $request = $this->tools->createRequest(
            'DELETE',
            '/api/weather/forecast',
        );

        $response = $application->handle($request);

        $this->assertSame(405, $response->getStatusCode());
    }

    /**
     * Verifies that route conflicts are reported internally
     * without exposing diagnostic details in HTTP responses.
     *
     * @param class-string<Throwable> $expectedException
     */
    #[DataProvider('routeConflictProvider')]
    public function testDoesNotExposeRouteConflictDetailsInHttpResponse(
        string $name,
        string $path,
        string $expectedException,
    ): void {
        $logger = $this->createMock(LoggerInterface::class);

        $logger->expects($this->once())
            ->method('error')
            ->with(
                'Unexpected failure while handling an HTTP request.',
                $this->callback(
                    static function (mixed $context) use ($expectedException): bool {
                        return is_array($context)
                            && ($context['exception'] ?? null)
                            instanceof $expectedException;
                    },
                ),
            );

        $applicationRoute = $this->tools->createStaticRoute(
            name: $name,
            path: $path,
            body: 'Internal application response',
        );

        $application = $this->createWeatherApplication(
            applicationRoutes: [$applicationRoute],
            logger: $logger,
        );

        $request = $this->tools->createRequest('GET', $path);

        $response = $application->handle($request);

        $this->assertJsonResponse(
            $response,
            500,
            '{"error":"Internal server error"}',
        );

        $this->assertMatchesRegularExpression(
            '/^[a-f0-9]{32}$/D',
            $response->getHeaderLine(RequestIdMiddleware::HEADER),
        );

        $headers = array_map(
            'strtolower',
            array_keys($response->getHeaders()),
        );

        sort($headers);

        $this->assertSame(
            ['content-type', 'x-request-id'],
            $headers,
        );
    }

    /**
     * Provides route conflicts that must remain private
     * when processing HTTP requests.
     *
     * @return iterable<string, array{
     *     string,
     *     string,
     *     class-string<Throwable>
     * }>
     */
    public static function routeConflictProvider(): iterable
    {
        yield 'duplicate controller route name' => [
            'weather.forecast.index',
            '/api/private/forecast',
            DuplicateRouteNameException::class,
        ];

        yield 'overlapping controller route methods' => [
            'application.private.forecast',
            '/api/weather/forecast',
            ConflictingRouteException::class,
        ];
    }

    /**
     * Creates an application using the Core service definitions
     * with a configurable Weather module and application routes.
     *
     * @param list<RouteDefinition> $applicationRoutes
     * @param LoggerInterface|null $logger Optional application logger.
     */
    private function createWeatherApplication(
        bool $enabled = true,
        array $applicationRoutes = [],
        ?LoggerInterface $logger = null,
    ): Application {
        $definitions = [
            WeatherService::class => new WeatherService('Montreal'),
        ];

        if ($logger !== null) {
            $definitions[LoggerInterface::class] = $logger;
        }

        $container = $this->tools->createContainer($definitions);

        $registry = $this->tools->createEnabledModuleRegistry(
            new ModuleDefinition(
                id: $this::MODULE_ID,
                moduleClass: WeatherModule::class,
                origin: ModuleOrigin::Community,
            ),
        );

        if (!$enabled) {
            $registry->disable($this::MODULE_ID);
        }

        $factory = $container->get(ApplicationFactory::class);

        $this->assertInstanceOf(ApplicationFactory::class, $factory);

        return $factory->create(
            registry: $registry,
            applicationRoutes: $applicationRoutes,
        );
    }
}
