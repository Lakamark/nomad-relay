<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * Provides the shared foundation for NomadRelay tests.
 */
abstract class TestBase extends TestCase
{
    protected TestTools $tools;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tools = new TestTools();
    }
}
