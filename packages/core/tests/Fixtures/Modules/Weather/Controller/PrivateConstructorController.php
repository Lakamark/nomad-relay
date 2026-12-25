<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Modules\Weather\Controller;

/**
 * Provides a controller with a private constructor
 * that must be excluded from controller discovery.
 */
final class PrivateConstructorController
{
    /**
     * Prevents direct instantiation of the controller.
     */
    private function __construct()
    {
    }
}
