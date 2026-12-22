<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support;

use Twig\Environment;
use Twig\Loader\LoaderInterface;

/**
 * Provides reusable construction tools for Twig tests.
 *
 * This class is intended exclusively for testing purposes.
 */
final readonly class TwigTools
{
    /**
     * Creates a Twig environment configured for template testing.
     *
     * Automatic escaping is disabled and strict variable
     * validation is enabled.
     *
     * @param LoaderInterface $loader Template loader.
     *
     * @return Environment The configured Twig environment.
     */
    public function createEnvironment(
        LoaderInterface $loader,
    ): Environment {
        return new Environment(
            $loader,
            [
                'autoescape' => false,
                'strict_variables' => true,
            ],
        );
    }
}
