<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use App\Modules\BuiltIn\StatusModule;
use NomadRelay\Application\ApplicationRuntime;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Monorepo\Tests\Support\Skeleton\SkeletonWorkspace;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the shared application bootstrap entry point
 * distributed with the standalone Skeleton.
 */
final class ApplicationBootstrapTest extends TestCase
{
    /**
     * Verifies that the shared bootstrap constructs a runtime
     * with the default status module registered and enabled.
     */
    public function testCreatesRuntimeWithDefaultStatusModule(): void
    {
        $bootstrapFile = dirname(__DIR__, 4)
            . '/packages/skeleton/bootstrap/app.php';

        $this->assertFileExists($bootstrapFile);

        $runtime = require $bootstrapFile;

        $this->assertInstanceOf(ApplicationRuntime::class, $runtime);

        $modules = $runtime->modules;

        $this->assertNotNull($modules);

        $definition = $modules->find('nomadrelay.status');

        $this->assertNotNull($definition);

        $this->assertSame(
            ModuleOrigin::BuiltIn,
            $definition->origin,
        );

        $this->assertTrue(
            $modules->isEnabled('nomadrelay.status')
        );
    }

    /**
     * Verifies that the shared application bootstrap exposes
     * the status endpoint according to its module activation state.
     *
     * @param bool $enabled Whether the status module is enabled.
     * @param int $expectedStatus Expected HTTP response status code.
     */
    #[DataProvider('moduleActivationProvider')]
    public function testStatusEndpointReflectsModuleActivationState(
        bool $enabled,
        int $expectedStatus,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepare();
            $workspace->configureStatusModule($enabled);

            $runtime = require $workspace->directory . '/bootstrap/app.php';

            $response = $runtime->application->handle(
                new ServerRequest('GET', '/api/status'),
            );

            $this->assertSame(
                $expectedStatus,
                $response->getStatusCode(),
                'The status endpoint must reflect the configured module activation state.'
            );
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Verifies that the shared bootstrap rejects non-boolean
     * module activation flags without coercing their values.
     *
     * @param mixed $enabled Invalid module activation flag.
     */
    #[DataProvider('invalidModuleActivationProvider')]
    public function testRejectsNonBooleanModuleActivation(
        mixed $enabled,
    ): void {
        $workspace = new SkeletonWorkspace();

        try {
            $workspace->prepare();

            $workspace->writeModuleConfiguration([
                'nomadrelay.status' => [
                    'class' => StatusModule::class,
                    'origin' => ModuleOrigin::BuiltIn,
                    'enabled' => $enabled,
                ],
            ]);

            $this->expectException(
                InvalidModuleDefinitionException::class
            );

            $this->expectExceptionMessageIs(
                'Module nomadrelay.status requires a boolean enabled flag.'
            );

            require $workspace->directory . '/bootstrap/app.php';
        } finally {
            $workspace->remove();
        }
    }

    /**
     * Provides status module activation states and their
     * corresponding HTTP response status codes.
     *
     * @return iterable<string, array{bool, int}>
     */
    public static function moduleActivationProvider(): iterable
    {
        yield 'enabled status module' => [
            true,
            200,
        ];

        yield 'disabled status module' => [
            false,
            404,
        ];
    }

    /**
     * Provides invalid module activation flags that must
     * never be implicitly converted to boolean values.
     *
     * @return iterable<string, array{mixed}>
     */
    public static function invalidModuleActivationProvider(): iterable
    {
        yield 'string false' => ['false'];

        yield 'string true' => ['true'];

        yield 'integer zero' => [0];

        yield 'integer one' => [1];

        yield 'null activation flag' => [null];
    }
}
