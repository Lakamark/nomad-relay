<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Configuration\Environment;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Provides an isolated filesystem environment for testing
 * application environment loading.
 *
 * Each test receives a unique temporary application directory.
 * Environment files are removed after every test execution.
 */
abstract class EnvironmentLoaderTestCase extends TestCase
{
    protected string $directory;

    /**
     * Create an isolated temporary application directory.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'nomad-relay-environment-'
            . bin2hex(random_bytes(16));

        if (!mkdir($this->directory, 0700)) {
            throw new RuntimeException(
                'Unable to create the temporary environment directory.'
            );
        }
    }

    /**
     * Remove temporary environment files and their directory
     * after each test execution.
     */
    protected function tearDown(): void
    {
        try {
            if (!isset($this->directory) || !is_dir($this->directory)) {
                return;
            }

            foreach (['.env', '.env.local', '.env.example'] as $filename) {
                $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

                if (is_file($path)) {
                    unlink($path);
                }
            }

            rmdir($this->directory);
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Write an environment file inside the isolated application
     * directory without modifying the actual project environment.
     *
     * @throws RuntimeException If the file cannot be written.
     */
    protected function writeEnvironmentFile(
        string $filename,
        string $contents,
    ): void {
        $path = $this->directory . DIRECTORY_SEPARATOR . $filename;

        $written = file_put_contents($path, $contents);

        if ($written === false || $written !== strlen($contents)) {
            throw new RuntimeException(
                'Unable to write the temporary environment file: ' . $filename
            );
        }
    }
}
