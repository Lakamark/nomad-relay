<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Bridge;

use SensitiveParameter;

/**
 * Represents application-specific weather settings used
 * by bridge integration tests.
 */
final readonly class WeatherConfig
{
    /**
     * Creates weather settings from resolved environment values.
     */
    public function __construct(
        #[SensitiveParameter]
        private string $apiKey,
        public string $location,
    ) {
    }

    /**
     * Determines whether an API key has been configured.
     */
    public function hasApiKey(): bool
    {
        return $this->apiKey !== '';
    }
}
