<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Integration\Bridge;

use NomadRelay\Application\Application;
use NomadRelay\Bridge\ApplicationBootstrapper;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Routing\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies application runtime construction through the optional bridge.
 */
final class ApplicationBootstrapperTest extends TestCase
{
    private string $directory;

    /**
     * Creates an isolated application directory for each test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . '/nomadrelay-bridge-'
            . bin2hex(random_bytes(8));

        $this->assertTrue(mkdir($this->directory, 0700));
    }

    /**
     * Removes temporary environment files and the application directory.
     */
    protected function tearDown(): void
    {
        try {
            if (isset($this->directory) && is_dir($this->directory)) {
                foreach (['.env', '.env.local'] as $filename) {
                    $path = $this->directory . '/' . $filename;

                    if (is_file($path)) {
                        unlink($path);
                    }
                }

                rmdir($this->directory);
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Verifies that a minimal application can be constructed without
     * configuration files, registered modules or a custom provider.
     */
    public function testCreatesMinimalApplicationRuntime(): void
    {
        $bootstrapper = new ApplicationBootstrapper();

        $runtime = $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: [],
        );

        $this->assertInstanceOf(Application::class, $runtime->application);
        $this->assertInstanceOf(Router::class, $runtime->router);
        $this->assertSame([], $runtime->router->routes());
    }

    /**
     * Verifies that invalid environment settings are rejected
     * during application runtime construction.
     *
     * @param string|null $filename Optional environment filename.
     * @param array<string, string> $systemEnvironment Explicit system values.
     */
    #[DataProvider('invalidEnvironmentSourceProvider')]
    public function testRejectsInvalidEnvironmentDuringRuntimeConstruction(
        ?string $filename,
        array $systemEnvironment,
    ): void {
        if ($filename !== null) {
            $contents = "APP_TIMEZONE=Invalid/Timezone\n";

            $this->assertSame(
                strlen($contents),
                file_put_contents(
                    $this->directory . '/' . $filename,
                    $contents
                )
            );
        }

        $bootstrapper = new ApplicationBootstrapper();

        $this->expectException(InvalidConfigurationException::class);

        $this->expectExceptionMessageMatches('/^APP_TIMEZONE\b/');

        $bootstrapper->createRuntime(
            projectDirectory: $this->directory,
            systemEnvironment: $systemEnvironment,
        );
    }

    /**
     * Provides invalid environment values from each supported source.
     *
     * @return iterable<string, array{
     *     string|null,
     *     array<string, string>
     * }>
     */
    public static function invalidEnvironmentSourceProvider(): iterable
    {
        yield 'invalid default environment file' => [
            '.env',
            [],
        ];

        yield 'invalid local environment file' => [
            '.env.local',
            [],
        ];

        yield 'invalid system environment' => [
            null,
            [
                'APP_TIMEZONE' => 'Invalid/Timezone',
            ],
        ];
    }
}
