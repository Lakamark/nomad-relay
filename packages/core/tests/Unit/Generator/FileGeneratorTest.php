<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Generator;

use NomadRelay\Exception\Generator\FileGenerationException;
use NomadRelay\Exception\Generator\InvalidGenerationArgumentException;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Tests\Support\TestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Random\RandomException;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Tests file generation and filesystem protection.
 */
final class FileGeneratorTest extends TestBase
{
    private string $directory;

    /**
     * @throws RandomException
     */
    protected function setUp(): void
    {
        parent::setUp();

        $directory = $this->tools
            ->filesystem()
            ->createTemporaryDirectory();

        $resolvedDirectory = realpath($directory);

        $this->assertNotFalse($resolvedDirectory);

        $this->directory = $resolvedDirectory;
    }

    public function testCreatesFileWithExpectedContents(): void
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'ExampleModule.php';

        $contents = "<?php\n\ndeclare(strict_types=1);\n";

        $generator = new FileGenerator();

        $generator->generate(
            path: $path,
            contents: $contents,
        );

        $this->assertFileExists($path);

        $this->assertSame(
            $contents,
            file_get_contents($path),
        );
    }

    public function testRejectsExistingFileAndPreservesContents(): void
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'ExampleModule.php';

        $originalContents = 'Original contents';

        $generator = new FileGenerator();

        $generator->generate(
            path: $path,
            contents: $originalContents,
        );

        try {
            $this->expectException(
                FileGenerationException::class,
            );

            $generator->generate(
                path: $path,
                contents: 'Replacement contents',
            );
        } finally {
            $this->assertFileExists($path);

            $this->assertSame(
                $originalContents,
                file_get_contents($path),
            );
        }
    }

    public function testCreatesEmptyFile(): void
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'empty.txt';

        $generator = new FileGenerator();

        $generator->generate(
            path: $path,
            contents: '',
        );

        $this->assertFileExists($path);

        $this->assertSame(
            '',
            file_get_contents($path),
        );
    }

    public function testCreatesMissingParentDirectories(): void
    {
        $directory = $this->directory
            . DIRECTORY_SEPARATOR
            . 'Modules'
            . DIRECTORY_SEPARATOR
            . 'Weather';

        $path = $directory
            . DIRECTORY_SEPARATOR
            . 'WeatherModule.php';

        $contents = "<?php\n\ndeclare(strict_types=1);\n";

        $this->assertDirectoryDoesNotExist($directory);

        $generator = new FileGenerator();

        $generator->generate(
            path: $path,
            contents: $contents,
        );

        $this->assertDirectoryExists($directory);

        $this->assertFileExists($path);

        $this->assertSame(
            $contents,
            file_get_contents($path),
        );
    }

    public function testRejectsFileAsParentDirectory(): void
    {
        $parent = $this->directory
            . DIRECTORY_SEPARATOR
            . 'Modules';

        $path = $parent
            . DIRECTORY_SEPARATOR
            . 'WeatherModule.php';

        $originalContents = 'Protected contents';

        $this->assertSame(
            strlen($originalContents),
            file_put_contents($parent, $originalContents),
        );

        $generator = new FileGenerator();

        try {
            $this->expectException(
                FileGenerationException::class,
            );

            $generator->generate(
                path: $path,
                contents: '<?php',
            );
        } finally {
            $this->assertFileExists($parent);

            $this->assertSame(
                $originalContents,
                file_get_contents($parent),
            );

            $this->assertFileDoesNotExist($path);
        }
    }

    public function testRejectsExistingDirectoryAsFileDestination(): void
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'ExampleModule.php';

        $this->assertTrue(mkdir($path));

        $existingFile = $path
            . DIRECTORY_SEPARATOR
            . 'protected.txt';

        $originalContents = 'Protected contents';

        $this->assertSame(
            strlen($originalContents),
            file_put_contents($existingFile, $originalContents),
        );

        $generator = new FileGenerator();

        try {
            $this->expectException(
                FileGenerationException::class,
            );

            $generator->generate(
                path: $path,
                contents: '<?php',
            );
        } finally {
            $this->assertDirectoryExists($path);

            $this->assertFileExists($existingFile);

            $this->assertSame(
                $originalContents,
                file_get_contents($existingFile),
            );
        }
    }

    public function testRejectsEmptyDestinationPath(): void
    {
        $generator = new FileGenerator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $generator->generate(
            path: '',
            contents: 'Example',
        );
    }

    public function testRejectsDestinationPathContainingNullByte(): void
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . "Example\0Module.php";

        $generator = new FileGenerator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $generator->generate(
            path: $path,
            contents: '<?php',
        );
    }

    public function testPreservesBinaryContents(): void
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'example.bin';

        $contents = "\x00\x01\x02\xFF\r\n";

        $generator = new FileGenerator();

        $generator->generate(
            path: $path,
            contents: $contents,
        );

        $this->assertFileExists($path);

        $this->assertSame(
            $contents,
            file_get_contents($path),
        );
    }

    public function testWrapsFilesystemDirectoryCreationFailure(): void
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'Modules'
            . DIRECTORY_SEPARATOR
            . 'WeatherModule.php';

        $cause = new IOException('Directory creation failed.');

        $filesystem = $this->createMock(Filesystem::class);

        $filesystem
            ->expects($this->once())
            ->method('mkdir')
            ->with(dirname($path))
            ->willThrowException($cause);

        $generator = new FileGenerator($filesystem);

        try {
            $generator->generate(
                path: $path,
                contents: '<?php',
            );

            $this->fail('Expected a file generation exception.');
        } catch (FileGenerationException $exception) {
            $this->assertSame(
                $cause,
                $exception->getPrevious(),
            );
        }

        $this->assertFileDoesNotExist($path);
    }

    public function testRejectsSymbolicLinkDestination(): void
    {
        $target = $this->directory
            . DIRECTORY_SEPARATOR
            . 'protected.php';

        $link = $this->directory
            . DIRECTORY_SEPARATOR
            . 'ExampleModule.php';

        $originalContents = 'Protected contents';

        $this->assertSame(
            strlen($originalContents),
            file_put_contents($target, $originalContents),
        );

        $this->createSymbolicLink($target, $link);

        $originalDestination = readlink($link);

        $this->assertNotFalse($originalDestination);
        $this->assertSame(realpath($target), realpath($link));

        $generator = new FileGenerator();

        try {
            $this->expectException(
                FileGenerationException::class,
            );

            $generator->generate(
                path: $link,
                contents: 'Replacement contents',
            );
        } finally {
            clearstatcache(true);

            $this->assertTrue(is_link($link));

            $this->assertSame(
                $originalDestination,
                readlink($link),
            );

            $this->assertFileExists($target);

            $this->assertSame(
                $originalContents,
                file_get_contents($target),
            );
        }
    }

    #[TestWith([false], 'absolute target')]
    #[TestWith([true], 'relative target')]
    public function testRejectsDanglingSymbolicLinkDestination(bool $relative): void
    {
        $target = $this->directory
            . DIRECTORY_SEPARATOR
            . 'missing.php';

        $link = $this->directory
            . DIRECTORY_SEPARATOR
            . 'ExampleModule.php';

        $this->assertTrue(touch($target));

        $destination = $relative ? basename($target) : $target;

        $this->createSymbolicLink($destination, $link);

        $this->assertTrue(is_link($link));
        $this->assertSame(realpath($target), realpath($link));

        $originalDestination = readlink($link);

        $this->assertNotFalse($originalDestination);

        $this->assertTrue(unlink($target));

        clearstatcache(true);

        $this->assertFileDoesNotExist($target);
        $this->assertTrue(is_link($link));

        $generator = new FileGenerator();

        try {
            $this->expectException(
                FileGenerationException::class,
            );

            $generator->generate(
                path: $link,
                contents: '<?php',
            );
        } finally {
            clearstatcache(true);

            $this->assertTrue(is_link($link));
            $this->assertFileDoesNotExist($target);

            $this->assertTrue(touch($target));

            clearstatcache(true);

            $this->assertSame(
                $originalDestination,
                readlink($link),
            );

            $this->assertSame(
                realpath($target),
                realpath($link),
            );
        }
    }

    public function testRejectsWindowsJunctionDestination(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped(
                'Windows junctions are only available on Windows.',
            );
        }

        $target = $this->directory
            . DIRECTORY_SEPARATOR
            . 'protected';

        $junction = $this->directory
            . DIRECTORY_SEPARATOR
            . 'junction';

        $this->assertTrue(mkdir($target));

        $targetFile = $target
            . DIRECTORY_SEPARATOR
            . 'protected.txt';

        $originalContents = 'Protected contents';

        $this->assertSame(
            strlen($originalContents),
            file_put_contents($targetFile, $originalContents),
        );

        try {
            $command = sprintf(
                'cmd.exe /c mklink /J "%s" "%s" 2>&1',
                $junction,
                $target,
            );

            exec($command, $output, $exitCode);

            $this->assertSame(
                0,
                $exitCode,
                implode(PHP_EOL, $output),
            );

            $this->assertNotFalse(readlink($junction));

            $generator = new FileGenerator();

            $this->expectException(
                FileGenerationException::class,
            );

            $generator->generate(
                path: $junction,
                contents: '<?php',
            );
        } finally {
            clearstatcache(true, $junction);

            $this->assertNotFalse(@readlink($junction));
            $this->assertDirectoryExists($target);
            $this->assertFileExists($targetFile);

            $this->assertSame(
                $originalContents,
                file_get_contents($targetFile),
            );
        }
    }

    #[DataProvider('streamWrapperProvider')]
    public function testRejectsStreamWrapperDestination(
        string $path,
    ): void {
        $generator = new FileGenerator();

        $this->expectException(
            InvalidGenerationArgumentException::class,
        );

        $generator->generate(
            path: $path,
            contents: 'Example',
        );
    }

    /**
     * Provides unsupported stream wrapper destinations.
     *
     * @return iterable<string, array{string}>
     */
    public static function streamWrapperProvider(): iterable
    {
        yield 'PHP memory' => ['php://memory'];
        yield 'PHP temporary stream' => ['php://temp'];
        yield 'Local file wrapper' => ['file:///example.php'];
        yield 'PHAR archive' => ['phar://archive.phar/example.php'];
        yield 'FTP wrapper' => ['ftp://example.invalid/example.php'];
        yield 'HTTP wrapper' => ['http://example.invalid/example.php'];
        yield 'Uppercase scheme' => ['PHP://memory'];
        yield 'Custom scheme' => ['custom+test://example.php'];
    }

    /**
     * Creates a symbolic link from the temporary test directory.
     *
     * The original working directory is restored even when symbolic
     * link creation fails or the test is skipped.
     */
    private function createSymbolicLink(
        string $destination,
        string $link,
    ): void {
        $workingDirectory = getcwd();

        $this->assertNotFalse($workingDirectory);

        try {
            $this->assertTrue(chdir($this->directory));

            if (!@symlink($destination, $link)) {
                $this->markTestSkipped(
                    'Symbolic link creation is not available.',
                );
            }
        } finally {
            $this->assertTrue(chdir($workingDirectory));
        }
    }
}
