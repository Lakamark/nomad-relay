<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Diagnostic;

use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Tests\Fixtures\Modules\Weather\Service\WeatherService;

/**
 * Simulates a diagnostic provided by a Community weather module.
 */
final readonly class WeatherDiagnostic implements DiagnosticInterface
{
    /**
     * Receives the weather service configured by the application.
     */
    public function __construct(
        private WeatherService $service,
    ) {
    }

    /**
     * Inspects the weather module configuration and cache.
     *
     * @return iterable<DiagnosticResult>
     */
    public function inspect(): iterable
    {
        yield DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: sprintf(
                'Weather configuration is valid for %s.',
                $this->service->location,
            ),
        );

        yield DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );
    }
}
