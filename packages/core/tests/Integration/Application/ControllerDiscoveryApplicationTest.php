<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Application;

use NomadRelay\Application\Application;
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Fixtures\Modules\Weather\WeatherModule;
use NomadRelay\Tests\Support\TestBase;
use NomadRelay\Tests\Support\Trait\HttpAssertionTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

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
     * Creates an application using the Core service definitions
     * with a configurable Weather module and application routes.
     *
     * @param list<RouteDefinition> $applicationRoutes
     */
    private function createWeatherApplication(
        bool $enabled = true,
        array $applicationRoutes = [],
    ): Application {
        $container = $this->tools->createContainer([
            WeatherService::class => new WeatherService('Montreal'),
        ]);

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
