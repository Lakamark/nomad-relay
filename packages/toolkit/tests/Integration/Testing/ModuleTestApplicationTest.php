<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Testing;

use NomadRelay\Toolkit\Testing\ModuleTestApplication;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\Climate\ClimateModule;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\WeatherModule;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\WeatherService;
use NomadRelay\Toolkit\Tests\Fixtures\Testing\GreetingModule;
use NomadRelay\Toolkit\Tests\Support\TestBase;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests community module activation, service isolation and controller discovery.
 */
final class ModuleTestApplicationTest extends TestBase
{
    /**
     * Verifies that a registered community module can handle
     * an HTTP GET request through the test application.
     */
    public function testHandlesGetRequestThroughCommunityModule(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->get('/api/greeting');

        $this->assertInstanceOf(ResponseInterface::class, $response);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"message":"Hello NomadRelay!"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that an unknown route returns the standard
     * Core HTTP 404 response.
     */
    public function testReturnsNotFoundForUnknownRoute(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
            ],
        );

        $response = $application->get('/api/unknown');

        $this->assertSame(404, $response->getStatusCode());

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"error":"Not found"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that application-defined services are available
     * to community modules through constructor injection.
     */
    public function testInjectsCustomServicesIntoCommunityModule(): void
    {
        $service = new WeatherService('Montreal');

        $application = ModuleTestApplication::create(
            modules: [
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => $service,
            ],
        );

        $response = $application->get('/api/weather');

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that applications using the same module maintain
     * independent service instances and configuration.
     */
    public function testIsolatesServicesBetweenApplications(): void
    {
        $montreal = ModuleTestApplication::create(
            modules: [
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Montreal'),
            ],
        );

        $quebec = ModuleTestApplication::create(
            modules: [
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Quebec'),
            ],
        );

        $montrealResponse = $montreal->get('/api/weather');
        $quebecResponse = $quebec->get('/api/weather');

        $this->assertSame(200, $montrealResponse->getStatusCode());
        $this->assertSame(200, $quebecResponse->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $montrealResponse->getBody(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Quebec"}',
            (string) $quebecResponse->getBody(),
        );

        $response = $montreal->get('/api/weather');

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $response->getBody(),
        );
    }

    /**
     * Verifies that multiple community modules expose their
     * respective routes within the same application.
     */
    public function testHandlesRequestsAcrossMultipleModules(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.greeting' => GreetingModule::class,
                'app.weather' => WeatherModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Montreal'),
            ],
        );

        $greeting = $application->get('/api/greeting');
        $weather = $application->get('/api/weather');

        $this->assertSame(200, $greeting->getStatusCode());
        $this->assertSame(200, $weather->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"message":"Hello NomadRelay!"}',
            (string) $greeting->getBody(),
        );

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Montreal"}',
            (string) $weather->getBody(),
        );
    }

    /**
     * Verifies that discovered controllers receive application-defined
     * dependencies through the Core container.
     */
    public function testHandlesRequestsThroughDiscoveredControllers(): void
    {
        $application = ModuleTestApplication::create(
            modules: [
                'app.climate' => ClimateModule::class,
            ],
            services: [
                WeatherService::class => new WeatherService('Quebec'),
            ],
        );

        $response = $application->get('/api/climate/forecast');

        $this->assertSame(200, $response->getStatusCode());

        $this->assertJsonStringEqualsJsonString(
            '{"location":"Quebec"}',
            (string) $response->getBody(),
        );
    }
}
