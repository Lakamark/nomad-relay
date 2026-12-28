<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonProcessRunner;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies environment configuration through the shared
 * application bootstrap distributed with the Skeleton.
 */
final class ApplicationBootstrapEnvironmentTest extends TestCase
{
    /**
     * Verifies that invalid application settings prevent
     * runtime construction regardless of their source.
     *
     * @param string|null $default Default environment file contents.
     * @param string|null $local Local environment file contents.
     * @param array<string, string> $environment System environment.
     */
    #[DataProvider('invalidEnvironmentProvider')]
    public function testRejectsInvalidApplicationEnvironment(
        ?string $default,
        ?string $local,
        array $environment,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepare();
            $workspace->prepareAutoloader();
            $workspace->writeModuleConfiguration([]);
            $workspace->writeEnvironmentFiles($default, $local);

            $runner = new SkeletonProcessRunner($workspace);

            $result = $runner->run(
                script: dirname(__DIR__)
                . '/Fixtures/Environment/ApplicationBootstrapRunner.php',
                arguments: [$workspace->directory],
                environment: $environment,
            );

            $this->assertSame(
                2,
                $result['exitCode'],
                $result['stderr'],
            );

            $this->assertSame('', $result['stdout']);

            $this->assertSame(
                InvalidConfigurationException::invalidTimezone()->getMessage(),
                $result['stderr'],
            );
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Provides invalid timezone settings from each supported
     * application environment source.
     *
     * @return iterable<string, array{
     *     string|null,
     *     string|null,
     *     array<string, string>
     * }>
     */
    public static function invalidEnvironmentProvider(): iterable
    {
        yield 'invalid default environment file' => [
            'APP_TIMEZONE=Invalid/Zone',
            null,
            [],
        ];

        yield 'invalid local environment file' => [
            null,
            'APP_TIMEZONE=Invalid/Zone',
            [],
        ];

        yield 'invalid system environment' => [
            null,
            null,
            ['APP_TIMEZONE' => 'Invalid/Zone'],
        ];
    }
}
