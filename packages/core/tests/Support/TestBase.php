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

    /**
     * Cleans up temporary filesystem resources owned by this test.
     */
    protected function tearDown(): void
    {
        try {
            if (isset($this->tools)) {
                $this->tools->filesystem()->cleanup();
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Creates a symbolic link for filesystem-related tests.
     *
     * Skips the current test when symbolic link creation
     * is unavailable in the execution environment.
     *
     * @param string $destination Absolute or relative target path.
     * @param string $link Path of the symbolic link to create.
     */
    protected function createSymbolicLink(
        string $destination,
        string $link,
    ): void {
        $created = $this->tools
            ->filesystem()
            ->tryCreateSymbolicLink(
                destination: $destination,
                link: $link,
            );

        if (!$created) {
            $this->markTestSkipped(
                'Symbolic link creation is not available.',
            );
        }
    }

    /**
     * Creates a Windows directory junction for filesystem tests.
     *
     * Skips the current test when the operating system
     * does not support Windows junctions.
     *
     * @param string $destination Existing target directory.
     * @param string $junction Path of the junction to create.
     */
    protected function createWindowsJunction(
        string $destination,
        string $junction,
    ): void {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped(
                'Windows junctions are only available on Windows.',
            );
        }

        $this->tools->filesystem()->createWindowsJunction(
            destination: $destination,
            junction: $junction,
        );
    }
}
