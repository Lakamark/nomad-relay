<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Support\Trait;

use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use RuntimeException;

/** Verifies fixture loading through the shared integration test base. */
final class FixtureLoaderTraitTest extends GeneratorIntegrationTestCase
{
    /** A fixture loaded individually and in a batch runs only once, in caller order. */
    public function testLoadsEachFixtureOnceInOrder(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $first = $this->fixture($root, 'first');
        $second = $this->fixture($root, 'second');
        $third = $this->fixture($root, 'third');

        $this->loadFixture($first);
        $this->assertSame('first', file_get_contents("$root/log"));

        $this->loadFixtures($second, $first, $third, $second);
        $this->assertSame('firstsecondthird', file_get_contents("$root/log"));
    }

    /** A missing file prevents execution of earlier fixtures in the batch. */
    public function testRejectsMissingFileBeforeLoadingBatch(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $first = $this->fixture($root, 'first');
        $missing = "$root/missing.php";

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($missing);
        try {
            $this->loadFixtures($first, $missing);
        } finally {
            $this->assertFileDoesNotExist("$root/log");
        }
    }

    /** Directories cannot be included as PHP files. */
    public function testRejectsDirectory(): void
    {
        $root = $this->filesystem->createTemporaryDirectory();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($root);
        $this->loadFixture($root);
    }

    /** Exercise unreadable files only where the host enforces Unix permissions. */
    public function testRejectsUnreadableFile(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('Windows file access depends on ACLs.');
        }

        $root = $this->filesystem->createTemporaryDirectory();
        $path = $this->fixture($root, 'restricted');
        $this->assertTrue(chmod($path, 0000));
        try {
            if (is_readable($path)) {
                $this->markTestSkipped('The process can read files without read permission.');
            }

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage($path);
            $this->loadFixture($path);
        } finally {
            chmod($path, 0600);
        }
    }

    /** Creates a PHP fixture that records its execution without declaring global symbols. */
    private function fixture(string $root, string $name): string
    {
        $path = "$root/$name.php";
        $this->filesystem->createFile(
            $path,
            "<?php file_put_contents(__DIR__ . '/log', '$name', FILE_APPEND);",
        );

        return $path;
    }
}
