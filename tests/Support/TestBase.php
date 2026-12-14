<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * Provides the shared foundation for NomadRelay tests.
 *
 * Initializes reusable test construction tools before each test.
 *
 * Each test receives its own tool instances, preventing
 * shared mutable state between tests.
 */
abstract class TestBase extends TestCase
{
    /**
     * Provides general-purpose test construction tools.
     */
    protected TestTools $tools;

    /**
     * Initializes the testing environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->tools = new TestTools();
    }
}
