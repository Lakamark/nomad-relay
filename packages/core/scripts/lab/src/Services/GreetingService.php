<?php

declare(strict_types=1);

namespace App\Services;

final readonly class GreetingService
{
    public function __construct(
        private string $applicationName,
    ) {
    }

    public function greet(string $name): string
    {
        return sprintf(
            'Hello %s, welcome to %s!',
            $name,
            $this->applicationName,
        );
    }
}