<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Http;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the distributed Skeleton HTTP entry point
 * using an isolated application workspace.
 */
final class HttpEntryPointTest extends TestCase
{
    private SkeletonWorkspace $workspace;

    /**
     * Prepare the shared bootstrap and HTTP entry point
     * in an isolated application workspace.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = new SkeletonWorkspace();

        $this->workspace->prepare();

        $this->workspace->copy('public/index.php');

        $this->workspace->copyFixture(
            dirname(__DIR__) . '/Fixtures/Http/Autoload.php',
            'vendor/autoload.php',
        );
    }

    /**
     * Remove the isolated application workspace.
     */
    protected function tearDown(): void
    {
        $this->workspace->remove();

        parent::tearDown();
    }

    /**
     * Verify that HTTP routing respects the module configuration
     * supplied by the application's shared bootstrap.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testHttpEntryPointUsesSharedModuleConfiguration(
        bool $enabled,
        string $expectedResponse,
    ): void {
        $this->workspace->configureStatusModule($enabled);

        $process = proc_open(
            [
                PHP_BINARY,
                '-d',
                'auto_prepend_file=',
                dirname(__DIR__) . '/Fixtures/Http/EntryPointRunner.php',
                $this->workspace->directory,
                $this->workspace->skeleton,
            ],
            [
                1 => ['pipe', 'w'],
                2 => ['file', $this->workspace->directory . '/stderr.log', 'w'],
            ],
            $pipes,
            $this->workspace->directory,
        );

        $this->assertIsResource($process);

        $output = stream_get_contents($pipes[1]);

        fclose($pipes[1]);

        $exitCode = proc_close($process);

        $errors = file_get_contents(
            $this->workspace->directory . '/stderr.log'
        );

        $this->assertSame(0, $exitCode, (string) $errors);
        $this->assertSame('', $errors);
        $this->assertIsString($output);

        $this->assertJsonStringEqualsJsonString(
            $expectedResponse,
            $output,
        );
    }

    /**
     * Provide enabled and disabled status module configurations.
     *
     * @return iterable<string, array{bool, string}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled status module' => [
            true,
            '{"status":"ok"}',
        ];

        yield 'disabled status module' => [
            false,
            '{"error":"Not found"}',
        ];
    }
}
