<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Support;

use InvalidArgumentException;
use NomadRelay\Tests\Support\FilesystemTools;
use PHPUnit\Framework\TestCase;
use Random\RandomException;

/**
 * Tests temporary directory creation and cleanup.
 */
final class FilesystemToolsTest extends TestCase
{
    private FilesystemTools $filesystem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filesystem = new FilesystemTools();
    }

    protected function tearDown(): void
    {
        try {
            $this->filesystem->cleanup();
        } finally {
            parent::tearDown();
        }
    }

    /**
     * @throws RandomException
     */
    public function testCreatesTemporaryDirectory(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $this->assertDirectoryExists($directory);
    }

    /**
     * @throws RandomException
     */
    public function testCreatesUniqueTemporaryDirectories(): void
    {
        $firstDirectory = $this->filesystem
            ->createTemporaryDirectory();

        $secondDirectory = $this->filesystem
            ->createTemporaryDirectory();

        $this->assertDirectoryExists($firstDirectory);
        $this->assertDirectoryExists($secondDirectory);

        $this->assertNotSame(
            $firstDirectory,
            $secondDirectory,
        );
    }

    /**
     * @throws RandomException
     */
    public function testRemovesOnlyRequestedTemporaryDirectory(): void
    {
        $firstDirectory = $this->filesystem
            ->createTemporaryDirectory();

        $secondDirectory = $this->filesystem
            ->createTemporaryDirectory();

        $this->filesystem->removeTemporaryDirectory(
            $firstDirectory,
        );

        $this->assertDirectoryDoesNotExist(
            $firstDirectory,
        );

        $this->assertDirectoryExists(
            $secondDirectory,
        );
    }

    /**
     * @throws RandomException
     */
    public function testRemovesTemporaryDirectoryRecursively(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $nestedDirectory = $directory
            . DIRECTORY_SEPARATOR
            . 'nested'
            . DIRECTORY_SEPARATOR
            . 'child';

        $this->assertTrue(
            mkdir($nestedDirectory, recursive: true),
        );

        $file = $nestedDirectory
            . DIRECTORY_SEPARATOR
            . 'example.txt';

        $this->assertSame(
            7,
            file_put_contents($file, 'Example'),
        );

        $this->assertFileExists($file);

        $this->filesystem->removeTemporaryDirectory(
            $directory,
        );

        $this->assertFileDoesNotExist($file);

        $this->assertDirectoryDoesNotExist(
            $nestedDirectory,
        );

        $this->assertDirectoryDoesNotExist(
            $directory,
        );
    }

    /**
     * @throws RandomException
     */
    public function testCleansUpAllTemporaryDirectories(): void
    {
        $firstDirectory = $this->filesystem
            ->createTemporaryDirectory();

        $secondDirectory = $this->filesystem
            ->createTemporaryDirectory();

        $thirdDirectory = $this->filesystem
            ->createTemporaryDirectory();

        $this->filesystem->cleanup();

        $this->assertDirectoryDoesNotExist(
            $firstDirectory,
        );

        $this->assertDirectoryDoesNotExist(
            $secondDirectory,
        );

        $this->assertDirectoryDoesNotExist(
            $thirdDirectory,
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsTemporaryDirectoryOwnedByAnotherInstance(): void
    {
        $otherFilesystem = new FilesystemTools();

        $directory = $otherFilesystem
            ->createTemporaryDirectory();

        try {
            $this->expectException(
                InvalidArgumentException::class,
            );

            $this->filesystem->removeTemporaryDirectory(
                $directory,
            );
        } finally {
            try {
                $this->assertDirectoryExists($directory);
            } finally {
                $otherFilesystem->cleanup();
            }
        }
    }

    /**
     * @throws RandomException
     */
    public function testCleanupIsIdempotent(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $this->filesystem->cleanup();

        $this->assertDirectoryDoesNotExist(
            $directory,
        );

        $this->filesystem->cleanup();

        $this->assertDirectoryDoesNotExist(
            $directory,
        );
    }

    /**
     * @throws RandomException
     */
    public function testDoesNotFollowSymbolicLinksDuringCleanup(): void
    {
        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $otherFilesystem = new FilesystemTools();

        $targetDirectory = $otherFilesystem
            ->createTemporaryDirectory();

        $targetFile = $targetDirectory
            . DIRECTORY_SEPARATOR
            . 'protected.txt';

        $link = $directory
            . DIRECTORY_SEPARATOR
            . 'external-link';

        try {
            $this->assertSame(
                9,
                file_put_contents($targetFile, 'Protected'),
            );

            if (!@symlink($targetDirectory, $link)) {
                $this->markTestSkipped(
                    'Symbolic link creation is not available.',
                );
            }

            $this->assertTrue(is_link($link));

            $this->filesystem->removeTemporaryDirectory(
                $directory,
            );

            $this->assertDirectoryDoesNotExist($directory);
            $this->assertDirectoryExists($targetDirectory);
            $this->assertFileExists($targetFile);

            $this->assertSame(
                'Protected',
                file_get_contents($targetFile),
            );
        } finally {
            $otherFilesystem->cleanup();
        }
    }

    /**
     * @throws RandomException
     */
    public function testDoesNotFollowWindowsJunctionsDuringCleanup(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped(
                'Windows junctions are only available on Windows.',
            );
        }

        $directory = $this->filesystem
            ->createTemporaryDirectory();

        $otherFilesystem = new FilesystemTools();

        $targetDirectory = $otherFilesystem
            ->createTemporaryDirectory();

        $targetFile = $targetDirectory
            . DIRECTORY_SEPARATOR
            . 'protected.txt';

        $junction = $directory
            . DIRECTORY_SEPARATOR
            . 'junction';

        try {
            $this->assertSame(
                9,
                file_put_contents($targetFile, 'Protected'),
            );

            $command = sprintf(
                'cmd.exe /c mklink /J "%s" "%s" 2>&1',
                $junction,
                $targetDirectory,
            );

            exec($command, $output, $exitCode);

            $this->assertSame(
                0,
                $exitCode,
                implode(PHP_EOL, $output),
            );

            $this->assertNotFalse(readlink($junction));

            $this->filesystem->removeTemporaryDirectory(
                $directory,
            );

            $this->assertDirectoryDoesNotExist($directory);
            $this->assertDirectoryExists($targetDirectory);
            $this->assertFileExists($targetFile);

            $this->assertSame(
                'Protected',
                file_get_contents($targetFile),
            );
        } finally {
            // Remove the junction before cleaning its target.
            if (@readlink($junction) !== false) {
                rmdir($junction);
            }

            $otherFilesystem->cleanup();
        }
    }

    /**
     * @throws RandomException
     */
    public function testCreatesSymbolicLinkWithRelativeTarget(): void
    {
        $directory = $this->filesystem->createTemporaryDirectory();

        $target = $directory . DIRECTORY_SEPARATOR . 'target.php';
        $link = $directory . DIRECTORY_SEPARATOR . 'link.php';

        $this->assertTrue(touch($target));

        $workingDirectory = getcwd();

        $this->assertNotFalse($workingDirectory);

        $created = $this->filesystem->tryCreateSymbolicLink(
            destination: 'target.php',
            link: $link,
        );

        $this->assertSame($workingDirectory, getcwd());

        if (!$created) {
            $this->markTestSkipped(
                'Symbolic link creation is not available.',
            );
        }

        $this->assertTrue(is_link($link));

        $this->assertSame(
            realpath($target),
            realpath($link),
        );
    }
}
