<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Http;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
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

        $runner = new SkeletonProcessRunner($this->workspace);

        $result = $runner->run(
            dirname(__DIR__) . '/Fixtures/Http/EntryPointRunner.php',
            [
                $this->workspace->directory,
                $this->workspace->skeleton,
            ],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);

        $this->assertJsonStringEqualsJsonString(
            $expectedResponse,
            $result['stdout'],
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
