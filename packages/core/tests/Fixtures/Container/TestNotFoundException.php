<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Fixtures\Container;

use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

/**
 * Simulates a missing container entry for testing
 * PSR-11 container resolution failures.
 */
final class TestNotFoundException extends RuntimeException implements NotFoundExceptionInterface
{
}
