<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Bridge;

use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Contracts\Bridge\ApplicationProviderInterface;
use NomadRelay\Tests\Fixtures\Modules\Http\AttributedHttpModule;
use SensitiveParameter;

/**
 * Registers weather settings and an HTTP module for
 * application bridge integration tests.
 */
final readonly class WeatherApplicationProvider implements ApplicationProviderInterface
{
    /**
     * Registers weather services when the weather module is enabled.
     *
     * @param array<string, string> $environment Resolved environment values.
     *
     * @return array<string, mixed> Application service definitions.
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistryView $modules,
    ): array {
        if (!$modules->isEnabled('lakamark.weather')) {
            return [];
        }

        return [
            WeatherConfig::class => new WeatherConfig(
                apiKey: $environment['WEATHER_API_KEY'],
                location: $environment['WEATHER_LOCATION'] ?? 'Quebec',
            ),

            AttributedHttpModule::class => static function (
                WeatherConfig $config,
            ): AttributedHttpModule {
                return new AttributedHttpModule(
                    $config->hasApiKey() ? $config->location : 'Unavailable'
                );
            },
        ];
    }
}
