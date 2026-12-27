<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Composer;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use ZipArchive;

/**
 * Protects the Toolkit distribution independently of local Composer installations.
 */
final class ToolkitArchiveTest extends TestCase
{
    /**
     * Compare the exported ZIP with the runtime files in the same committed tree.
     */
    public function testArchiveContainsOnlyUnmodifiedRuntimeFiles(): void
    {
        $tree = 'HEAD:packages/toolkit';
        $files = new Filesystem();
        $lab = sys_get_temp_dir() . '/toolkit archive ' . bin2hex(random_bytes(8));
        $path = $lab . '/toolkit.zip';

        try {
            $files->mkdir($lab);
            $this->git('archive', '--format=zip', '--output=' . $path, $tree);
            $expected = $this->runtimeFiles($tree);
            $actual = $this->archiveFiles($path);

            $this->assertSame(array_keys($expected), array_keys($actual));

            foreach ($expected as $name => $objectId) {
                $this->assertNotSame('.gitkeep', basename($name), $name);
                $this->assertSame($objectId, $actual[$name], 'Modified archive entry: ' . $name);
            }
        } finally {
            $files->remove($lab);
        }
    }

    /**
     * Read tracked blob IDs without applying export-ignore or consulting the checkout.
     *
     * @return array<string, string>
     */
    private function runtimeFiles(string $tree): array
    {
        $required = ['composer.json', 'LICENSE', 'README.md'];
        $listing = $this->git('ls-tree', '-r', '-z', $tree, '--', 'src', 'templates', ...$required);
        $files = [];

        foreach (explode("\0", rtrim($listing, "\0")) as $entry) {
            $this->assertNotEmpty($entry, 'Empty Toolkit tree.');
            [$metadata, $name] = explode("\t", $entry, 2);
            [, $type, $id] = explode(' ', $metadata);
            $this->assertSame('blob', $type, $name);
            $files[$name] = $id;
        }

        foreach ($required as $name) {
            $this->assertArrayHasKey($name, $files);
        }

        foreach (['src/', 'templates/'] as $prefix) {
            $this->assertNotEmpty(array_filter(
                array_keys($files),
                static fn (string $name): bool => str_starts_with($name, $prefix),
            ), 'Missing runtime directory: ' . $prefix);
        }

        ksort($files, SORT_STRING);

        return $files;
    }

    /**
     * Compute Git blob IDs from uncompressed bytes, preserving case and line endings.
     *
     * @return array<string, string>
     */
    private function archiveFiles(string $path): array
    {
        $algorithm = trim($this->git('rev-parse', '--show-object-format'));
        $archive = new ZipArchive();
        $this->assertTrue($archive->open($path, ZipArchive::RDONLY));
        $files = [];

        try {
            for ($index = 0; $index < $archive->numFiles; ++$index) {
                $name = $archive->getNameIndex($index);
                $this->assertIsString($name);

                if (str_ends_with($name, '/')) {
                    continue;
                }

                $this->assertArrayNotHasKey($name, $files);
                $bytes = $archive->getFromIndex($index);
                $this->assertIsString($bytes, $name);
                $files[$name] = hash($algorithm, 'blob ' . strlen($bytes) . "\0" . $bytes);
            }
        } finally {
            $archive->close();
        }

        ksort($files, SORT_STRING);

        return $files;
    }

    /**
     * Run Git at the monorepo root without a shell and preserve binary output.
     */
    private function git(string ...$arguments): string
    {
        $process = proc_open(
            ['git', ...$arguments],
            [1 => ['pipe', 'wb'], 2 => STDERR],
            $pipes,
            dirname(__DIR__, 3),
        );
        $this->assertIsResource($process);

        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $this->assertSame(0, proc_close($process), 'Git failed: ' . $arguments[0]);
        $this->assertIsString($output);

        return $output;
    }
}
