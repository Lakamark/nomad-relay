<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support;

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
    protected FilesystemTools $filesystem;
    protected TwigTools $twig;
    protected ConsoleTools $console;

    /**
     * Initializes the testing environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->filesystem = new FilesystemTools();
        $this->twig = new TwigTools();
        $this->console = new ConsoleTools();
    }

    /**
     * Cleans up temporary filesystem resources owned by this test.
     */
    protected function tearDown(): void
    {
        try {
            if (isset($this->filesystem)) {
                $this->filesystem->cleanup();
            }
        } finally {
            parent::tearDown();
        }
    }
}
