<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Console;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the distributed Skeleton relay CLI entry point
 * using an isolated application workspace.
 */
final class ConsoleEntryPointTest extends TestCase
{
    private SkeletonWorkspace $workspace;

    /**
     * Prepare the console executable and shared bootstrap files.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = new SkeletonWorkspace();

        $this->workspace->prepare();
        $this->workspace->prepareAutoloader();
        $this->workspace->copy('bootstrap/console.php');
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
     * Verifies that the relay CLI uses the module configuration
     * supplied by the shared application bootstrap.
     *
     * @param bool $enabled Whether the status module is enabled.
     * @param string $expectedState Expected module activation state.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testRelayEntryPointUsesSharedModuleConfiguration(
        bool $enabled,
        string $expectedState,
    ): void {
        $this->assertFileExists(
            dirname(__DIR__, 4) . '/packages/skeleton/relay',
            'The Skeleton must provide a relay CLI entry point.'
        );

        $this->workspace->copy('relay');
        $this->workspace->configureStatusModule($enabled);

        $runner = new SkeletonProcessRunner($this->workspace);

        $result = $runner->run(
            'relay',
            [
                'module:list',
                '--no-ansi',
                '--no-interaction',
            ],
        );

        $this->assertSame(
            0,
            $result['exitCode'],
            $result['stderr'],
        );

        $this->assertSame('', $result['stderr']);

        $this->assertMatchesRegularExpression(
            '/nomadrelay\.status\s+built-in\s+' . $expectedState . '\b/',
            $result['stdout'],
        );
    }

    /**
     * Provides the expected status module activation states.
     *
     * @return iterable<string, array{bool, string}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled status module' => [
            true,
            'enabled',
        ];

        yield 'disabled status module' => [
            false,
            'disabled',
        ];
    }
}
