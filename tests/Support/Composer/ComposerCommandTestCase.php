<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Support\Composer;

use PHPUnit\Framework\TestCase;

/**
 * Runs isolated Composer commands for monorepo integration tests.
 */
abstract class ComposerCommandTestCase extends TestCase
{
    /**
     * Runs Composer offline with a private home and returns combined stdout and stderr.
     */
    protected function runComposer(
        string $directory,
        string $arguments,
        ?string $manifest = null,
        int $expectedStatus = 0,
    ): string {
        $env = getenv();
        unset($env['COMPOSER'], $env['COMPOSER_VENDOR_DIR']);
        if ($manifest !== null) {
            $env['COMPOSER'] = $manifest;
        }

        // Temporary projects have no Git history from which Composer can infer a version.
        $env['COMPOSER_ROOT_VERSION'] = 'dev-main';
        $env['COMPOSER_HOME'] = $directory . '/.composer-home';
        $env['COMPOSER_DISABLE_NETWORK'] = '1';
        $log = $directory . '/composer-output.log';
        $process = proc_open(
            'composer --no-interaction --no-plugins ' . $arguments,
            [1 => ['file', $log, 'w'], 2 => ['redirect', 1]],
            $pipes,
            $directory,
            $env,
        );
        $this->assertIsResource($process);
        $status = proc_close($process);
        $output = (string) file_get_contents($log);
        $this->assertSame($expectedStatus, $status, $output);

        return $output;
    }
}
