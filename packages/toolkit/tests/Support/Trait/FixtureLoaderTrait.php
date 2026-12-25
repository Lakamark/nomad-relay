<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Support\Trait;

use RuntimeException;

/** Loads trusted local PHP fixtures without managing their creation or cleanup. */
trait FixtureLoaderTrait
{
    /** Loads one fixture at most once per PHP process. */
    protected function loadFixture(string $path): void
    {
        $this->loadFixtures($path);
    }

    /**
     * Checks every path before executing fixtures in the supplied order.
     * Different files must still declare unique classes within the process.
     *
     * @throws RuntimeException When a path does not identify a readable file.
     */
    protected function loadFixtures(string ...$paths): void
    {
        $files = [];
        foreach ($paths as $path) {
            $file = realpath($path);
            if ($file === false || !is_file($file) || !is_readable($file)) {
                throw new RuntimeException(sprintf('Expected a readable PHP fixture file at "%s".', $path));
            }

            $files[] = $file;
        }

        foreach ($files as $file) {
            require_once $file;
        }
    }
}
