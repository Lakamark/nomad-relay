<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Tests\Fixtures\Diagnostic\WeatherDiagnostic;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests diagnostic resolution through the Core dependency
 * injection container.
 */
final class DiagnosticDependencyInjectionTest extends TestBase
{
    /**
     * Verifies that diagnostics receive application services
     * through constructor injection.
     */
    #[DataProvider('locationProvider')]
    public function testInjectsServicesIntoDiagnostic(
        string $location,
    ): void {
        $container = $this->tools->createContainer([
            WeatherService::class => new WeatherService($location),
        ]);

        $diagnostic = $container->get(WeatherDiagnostic::class);

        $this->assertInstanceOf(
            DiagnosticInterface::class,
            $diagnostic,
        );

        $results = [...$diagnostic->inspect()];

        $this->assertCount(2, $results);

        $this->assertSame(
            DiagnosticSeverity::Success,
            $results[0]->severity,
        );

        $this->assertSame(
            'weather.configuration.valid',
            $results[0]->code,
        );

        $this->assertSame(
            sprintf('Weather configuration is valid for %s.', $location),
            $results[0]->message,
        );
    }

    /**
     * Provides independent weather service configurations.
     *
     * @return iterable<string, array{string}>
     */
    public static function locationProvider(): iterable
    {
        yield 'Montreal configuration' => ['Montréal'];

        yield 'Quebec configuration' => ['Québec'];

        yield 'Toronto configuration' => ['Toronto'];
    }
}
