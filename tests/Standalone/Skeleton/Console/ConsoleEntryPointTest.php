<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Console;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the distributed Skeleton console executable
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
        $this->workspace->copy('bin/console');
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
     * Verifies that the console executable uses the module
     * configuration supplied by the shared bootstrap.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testConsoleEntryPointUsesSharedModuleConfiguration(
        bool $enabled,
        string $expectedState,
    ): void {
        $this->workspace->configureStatusModule($enabled);

        $process = proc_open(
            [
                PHP_BINARY,
                '-d',
                'auto_prepend_file=',
                $this->workspace->directory . '/bin/console',
                'module:list',
                '--no-ansi',
                '--no-interaction',
            ],
            [
                1 => ['pipe', 'w'],
                2 => [
                    'file',
                    $this->workspace->directory . '/stderr.log',
                    'w',
                ],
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

        $this->assertMatchesRegularExpression(
            '/nomadrelay\.status\s+built-in\s+' . $expectedState . '\b/',
            $output,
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
