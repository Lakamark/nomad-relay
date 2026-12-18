<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DistributionStatusCliTest extends TestCase
{
    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArgumentsProvider')]
    public function testInvalidArgumentsDisplayUsage(array $arguments): void
    {
        $directory = dirname(__DIR__, 2);
        $script = $directory . '/scripts/distribution/status.php';

        $this->assertFileExists($script);

        $process = proc_open(
            [PHP_BINARY, $script, ...$arguments],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $directory,
        );

        $this->assertIsResource($process);

        fclose($pipes[0]);

        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        $this->assertSame(2, $exitCode);
        $this->assertSame('', $output);
        $this->assertSame(
            'Usage: composer distribution:status <package>' . PHP_EOL,
            $error,
        );
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function invalidArgumentsProvider(): iterable
    {
        yield 'missing package' => [[]];
        yield 'unknown package' => [['unknown-package']];
        yield 'extra arguments' => [['core', 'unexpected']];
    }
}
