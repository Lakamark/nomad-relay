<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Standalone\Skeleton\Bootstrap;

use App\Bootstrap;
use InvalidArgumentException;
use NomadRelay\Modules\ModuleOrigin;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the default Skeleton bootstrap configuration.
 */
final class BootstrapTest extends TestCase
{
    /**
     * Ensures an application without registered modules starts
     * successfully and returns HTTP 404 for the status endpoint.
     */
    public function testAcceptsEmptyModuleConfiguration(): void
    {
        $bootstrap = new Bootstrap([]);

        $request = new ServerRequest('GET', '/api/status');

        $response = $bootstrap->runtime->application->handle($request);

        $this->assertSame(404, $response->getStatusCode());
    }


    /**
     * Ensures module identifiers must be strings.
     */
    public function testRejectsNumericModuleIdentifier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Module identifiers must be strings.');

        new Bootstrap([
            123 => [],
        ]);
    }

    /**
     * Ensures every module configuration is an array.
     */
    public function testRejectsInvalidModuleConfiguration(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Module example.module configuration must be an array.'
        );

        new Bootstrap([
            'example.module' => 'invalid',
        ]);
    }

    /**
     * Ensures a module class name is required.
     */
    public function testRejectsMissingModuleClass(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Module example.module requires a class name.'
        );

        new Bootstrap([
            'example.module' => [],
        ]);
    }

    /**
     * Ensures module origins must use the Core enumeration.
     */
    public function testRejectsInvalidModuleOrigin(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Module example.module requires a valid origin.'
        );

        new Bootstrap([
            'example.module' => [
                'class' => 'ExampleModule',
                'origin' => 'invalid',
                'enabled' => true,
            ],
        ]);
    }

    /**
     * Ensures string values cannot accidentally enable a module.
     */
    public function testRejectsNonBooleanEnabledFlag(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Module example.module requires a boolean enabled flag.'
        );

        new Bootstrap([
            'example.module' => [
                'class' => 'ExampleModule',
                'origin' => ModuleOrigin::BuiltIn,
                'enabled' => 'false',
            ],
        ]);
    }
}
