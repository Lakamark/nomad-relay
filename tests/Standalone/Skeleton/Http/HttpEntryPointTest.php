<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Verifies the distributed Skeleton HTTP entry point
 * using an isolated application workspace.
 */
final class HttpEntryPointTest extends TestCase
{
    private Filesystem $files;
    private string $directory;
    private string $skeleton;

    /**
     * Prepare an isolated copy of the application entry points.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();

        $this->directory = sys_get_temp_dir()
            . '/nomadrelay-http-'
            . bin2hex(random_bytes(8));

        $this->skeleton = dirname(__DIR__, 4)
            . '/packages/skeleton';

        $this->files->copy(
            $this->skeleton . '/public/index.php',
            $this->directory . '/public/index.php',
        );

        $this->files->copy(
            $this->skeleton . '/bootstrap/app.php',
            $this->directory . '/bootstrap/app.php',
        );

        $this->files->copy(
            $this->skeleton . '/config/environment.php',
            $this->directory . '/config/environment.php',
        );

        $this->files->copy(
            dirname(__DIR__) . '/Fixtures/Http/Autoload.php',
            $this->directory . '/vendor/autoload.php',
        );
    }

    /**
     * Remove the isolated application workspace.
     */
    protected function tearDown(): void
    {
        $this->files->remove($this->directory);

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
        $modules = require $this->skeleton . '/config/modules.php';

        $modules['nomadrelay.status']['enabled'] = $enabled;

        $this->files->dumpFile(
            $this->directory . '/config/modules.php',
            "<?php\n\nreturn " . var_export($modules, true) . ";\n",
        );

        $process = proc_open(
            [
                PHP_BINARY,
                '-d',
                'auto_prepend_file=',
                dirname(__DIR__) . '/Fixtures/Http/EntryPointRunner.php',
                $this->directory,
                $this->skeleton,
            ],
            [
                1 => ['pipe', 'w'],
                2 => ['file', $this->directory . '/stderr.log', 'w'],
            ],
            $pipes,
            $this->directory,
        );

        $this->assertIsResource($process);

        $output = stream_get_contents($pipes[1]);

        fclose($pipes[1]);

        $exitCode = proc_close($process);

        $errors = file_get_contents(
            $this->directory . '/stderr.log'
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
