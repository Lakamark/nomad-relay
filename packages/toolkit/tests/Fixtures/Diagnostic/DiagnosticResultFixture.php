<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Fixtures\Diagnostic;

use NomadRelay\Diagnostic\DiagnosticResult;

/**
 * Creates fresh weather diagnostic results for Toolkit tests.
 * Reuse a returned instance when a scenario requires identical objects.
 */
final class DiagnosticResultFixture
{
    private function __construct()
    {
    }

    /**
     * Creates a result for the weather.configuration.valid diagnostic code.
     */
    public static function configurationValid(): DiagnosticResult
    {
        return DiagnosticResult::success(
            code: 'weather.configuration.valid',
            message: 'Weather configuration is valid.',
        );
    }

    /**
     * Creates a result for the weather.cache.enabled diagnostic code.
     */
    public static function cacheEnabled(): DiagnosticResult
    {
        return DiagnosticResult::info(
            code: 'weather.cache.enabled',
            message: 'Weather caching is enabled.',
        );
    }

    /**
     * Creates a result for the weather.cache.expired diagnostic code.
     */
    public static function cacheExpired(): DiagnosticResult
    {
        return DiagnosticResult::warning(
            code: 'weather.cache.expired',
            message: 'Weather cache has expired.',
        );
    }

    /**
     * Creates a result for the weather.service.unavailable diagnostic code.
     */
    public static function serviceUnavailable(): DiagnosticResult
    {
        return DiagnosticResult::error(
            code: 'weather.service.unavailable',
            message: 'Weather service is unavailable.',
        );
    }

    /**
     * Creates a result for the weather.cache.outdated diagnostic code.
     */
    public static function cacheOutdated(): DiagnosticResult
    {
        return DiagnosticResult::warning(
            code: 'weather.cache.outdated',
            message: 'Weather cache is outdated.',
        );
    }

    /**
     * Creates a result for the weather.configuration.invalid diagnostic code.
     */
    public static function configurationInvalid(): DiagnosticResult
    {
        return DiagnosticResult::error(
            code: 'weather.configuration.invalid',
            message: 'Weather configuration is invalid.',
        );
    }
}
