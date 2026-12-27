<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Configuration;

/**
 * Simulates an existing environment file that cannot be opened.
 *
 * This stream wrapper provides deterministic filesystem failures
 * without modifying operating system permissions.
 *
 * Intended exclusively for automated tests.
 */
final class UnreadableEnvironmentStream
{
    /**
     * Stream context supplied by PHP.
     *
     * @var resource|null
     */
    public mixed $context = null;

    /**
     * Simulate an existing environment file according to the
     * requested virtual application directory.
     *
     * The local-only directory simulates a missing default file
     * and an existing but unreadable local environment file.
     *
     * @return array<int|string, int>|false
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- Required by the PHP stream wrapper API.
    public function url_stat(string $path, int $flags): array|false
    {
        if (
            str_contains($path, '://local-only')
            && str_ends_with($path, DIRECTORY_SEPARATOR . '.env')
        ) {
            return false;
        }

        return stat(__FILE__);
    }
}
