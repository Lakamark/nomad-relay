<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Support;

use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies isolated PHP process execution for standalone
 * Skeleton integration tests.
 */
final class SkeletonProcessRunnerTest extends TestCase
{
    /**
     * Verifies that an explicitly empty environment prevents
     * application variables from leaking into the child process.
     */
    public function testExplicitEnvironmentExcludesParentVariables(): void
    {
        $workspace = new SkeletonWorkspace();

        $previousValue = getenv('NOMADRELAY_TEST_VALUE');

        try {
            $workspace->prepare();

            $this->assertTrue(
                putenv('NOMADRELAY_TEST_VALUE=parent-value')
            );

            $runner = new SkeletonProcessRunner($workspace);

            $result = $runner->run(
                script: dirname(__DIR__)
                . '/Fixtures/Environment/EnvironmentRunner.php',
                environment: [],
            );

            $this->assertSame(
                0,
                $result['exitCode'],
                $result['stderr'],
            );

            $this->assertSame('', $result['stderr']);

            $this->assertSame(
                'undefined',
                $result['stdout'],
                'Explicit environments must exclude parent application variables.'
            );
        } finally {
            if ($previousValue === false) {
                putenv('NOMADRELAY_TEST_VALUE');
            } else {
                putenv('NOMADRELAY_TEST_VALUE=' . $previousValue);
            }

            $workspace->remove();
        }
    }

    /**
     * Verifies that explicitly supplied environment variables
     * are available to the child process.
     *
     * @param array<string, string> $environment Process environment.
     * @param string $expectedValue Expected variable value.
     */
    #[DataProvider('processEnvironmentProvider')]
    public function testExecutesWithExplicitEnvironment(
        array $environment,
        string $expectedValue,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepare();

            $runner = new SkeletonProcessRunner($workspace);

            $result = $runner->run(
                script: dirname(__DIR__)
                . '/Fixtures/Environment/EnvironmentRunner.php',
                environment: $environment,
            );

            $this->assertSame(
                0,
                $result['exitCode'],
                $result['stderr'],
            );

            $this->assertSame('', $result['stderr']);

            $this->assertSame(
                $expectedValue,
                $result['stdout'],
            );
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Provides explicit child process environment configurations.
     *
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function processEnvironmentProvider(): iterable
    {
        yield 'custom environment value' => [
            ['NOMADRELAY_TEST_VALUE' => 'NomadeHome'],
            'NomadeHome',
        ];

        yield 'alternative environment value' => [
            ['NOMADRELAY_TEST_VALUE' => 'NomadeOffice'],
            'NomadeOffice',
        ];

        yield 'empty environment' => [
            [],
            'undefined',
        ];
    }
}
