<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies application service provider registration through
 * the shared Skeleton bootstrap.
 */
final class ApplicationProviderBootstrapTest extends TestCase
{
    /**
     * Verifies that the application provider receives the resolved
     * environment and module activation state exactly once.
     *
     * @param bool $enabled Whether the status module is enabled.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testRegistersApplicationServicesDuringBootstrap(
        bool $enabled,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepare();
            $workspace->configureStatusModule($enabled);

            $workspace->writeEnvironmentFiles(
                default: 'APP_NAME=Default',
                local: 'APP_NAME=NomadeHome',
            );

            $runner = new SkeletonProcessRunner($workspace);

            $result = $runner->run(
                script: dirname(__DIR__)
                . '/Fixtures/Providers/ApplicationProviderRunner.php',
                arguments: [$workspace->directory],
                environment: [],
            );

            $this->assertSame(
                0,
                $result['exitCode'],
                $result['stderr'],
            );

            $this->assertSame('', $result['stderr']);

            $calls = json_decode(
                $result['stdout'],
                true,
                flags: JSON_THROW_ON_ERROR,
            );

            $this->assertSame(
                [
                    [
                        'name' => 'NomadeHome',
                        'enabled' => $enabled,
                    ],
                ],
                $calls,
                'The application provider must receive the resolved '
                . 'environment and module activation state exactly once.'
            );
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Provides the supported status module activation states.
     *
     * @return iterable<string, array{bool}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled status module' => [true];

        yield 'disabled status module' => [false];
    }
}
