<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support\Composer;

use PHPUnit\Framework\TestCase;

/**
 * Runs the manifest generator in a temporary directory for each scenario.
 */
abstract class ToolkitManifestTestCase extends TestCase
{
    /**
     * Checks that a failed refresh leaves the public input and previous local output intact.
     * Returns the captured error stream for confidentiality assertions.
     */
    protected function assertRejectedRefreshPreservesFiles(string $invalid): string
    {
        [
            'publicAfter' => $after,
            'manifest' => $manifest,
            'localBefore' => $before,
            'localAfter' => $preserved,
            'stderr' => $stderr,
        ] = $this->generateLocalManifest(
            updatedPublic: $invalid,
            expectedRefreshStatus: 1,
        );

        $this->assertSame('dev-main', $manifest['require']['lakamark/nomad-relay-core']);
        $this->assertSame($invalid, $after);
        $this->assertSame($before, $preserved);

        return $stderr;
    }

    /**
     * Captures generator errors separately and checks the process exit status.
     */
    private function runGenerator(string $script, string $directory, int $expectedStatus = 0): string
    {
        $process = proc_open([PHP_BINARY, $script, $directory], [2 => ['pipe', 'w']], $pipes, $directory);
        $this->assertIsResource($process);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $this->assertSame($expectedStatus, proc_close($process), (string) $error);

        if ($expectedStatus !== 0) {
            $this->assertNotSame('', trim((string) $error));
        }

        return (string) $error;
    }

    /**
     * Runs the generator in isolation and returns the original bytes,
     * the public file after execution and the decoded and raw local manifest.
     *
     * @param array<string, mixed> $sections
     * @param bool $repeat Run again in place.
     * @param string|null $updatedPublic Replace the public file before a second execution.
     * @param int $expectedRefreshStatus Expected exit code for the second execution only.
     * @return array{
     *     publicBefore: string, publicAfter: string, manifest: array<string, mixed>,
     *     localBefore: string, localAfter: string|null, stderr: string
     * }
     */
    protected function generateLocalManifest(
        array $sections = [],
        bool $repeat = false,
        ?string $updatedPublic = null,
        int $expectedRefreshStatus = 0,
    ): array {
        $directory = sys_get_temp_dir() . '/nomadrelay-manifest-' . bin2hex(random_bytes(8));
        $this->assertTrue(mkdir($directory, 0700));

        $public = $directory . '/composer.json';
        $local = $directory . '/composer.local.json';

        $json = <<<'JSON'
{
  "name": "lakamark/nomad-relay-toolkit",
  "require": {
    "php": "^8.4.1",
    "lakamark/nomad-relay-core": "^0.1.0-alpha.5"
  }
}
JSON;

        if ($sections !== []) {
            $base = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $json = json_encode(array_replace_recursive($base, $sections), JSON_THROW_ON_ERROR);
        }

        $original = str_replace("\n", "\r\n", str_replace("\r\n", "\n", $json)) . "\r\n";

        try {
            $this->assertSame(strlen($original), file_put_contents($public, $original));
            $this->assertFileDoesNotExist($local);

            $script = dirname(__DIR__, 3) . '/scripts/composer/prepare-toolkit.php';
            $this->assertFileExists($script);

            $this->runGenerator($script, $directory);
            $this->assertFileExists($local);

            $localJson = file_get_contents($local);
            $manifest = json_decode($localJson, true, 512, JSON_THROW_ON_ERROR);
            $second = null;
            $stderr = '';

            if ($repeat || $updatedPublic !== null) {
                $this->assertSame($original, file_get_contents($public));

                if ($updatedPublic !== null) {
                    $this->assertSame(strlen($updatedPublic), file_put_contents($public, $updatedPublic));
                }

                $stderr = $this->runGenerator($script, $directory, $expectedRefreshStatus);
                $second = file_get_contents($local);
            }

            return [
                'publicBefore' => $original,
                'publicAfter' => file_get_contents($public),
                'manifest' => $manifest,
                'localBefore' => $localJson,
                'localAfter' => $second,
                'stderr' => $stderr,
            ];
        } finally {
            foreach ([$local, $public] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }

            rmdir($directory);
        }
    }
}
