<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Integration\Generator\Module;

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Toolkit\Tests\Support\GeneratorIntegrationTestCase;
use NomadRelay\Toolkit\Tests\Support\Trait\HttpTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ServerRequestFactoryInterface;

/**
 * Tests generated HTTP modules through the complete
 * NomadRelay application pipeline.
 *
 * Verifies both explicit and attribute-based routing.
 */
final class ModuleHttpApplicationTest extends GeneratorIntegrationTestCase
{
    use HttpTestTrait;

    #[DataProvider('httpModuleProvider')]
    public function testGeneratedModuleHandlesHttpRequest(
        string $name,
        bool $attributes,
        string $moduleId,
        string $requestPath,
    ): void {
        $this->generateAndLoadHttpModule(
            name: $name,
            attributes: $attributes,
        );

        $moduleClass = sprintf(
            'NomadRelayGenerated\\Http\\%s\\%sModule',
            $name,
            $name,
        );

        $registry = ModuleRegistry::fromDefinitions(
            definitions: [
                new ModuleDefinition(
                    id: $moduleId,
                    moduleClass: $moduleClass,
                    origin: ModuleOrigin::Community,
                ),
            ],
            enabledModuleIds: [$moduleId],
        );

        $container = new ContainerFactory()->create();

        $applicationFactory = $container->get(
            ApplicationFactory::class,
        );

        $this->assertInstanceOf(
            ApplicationFactory::class,
            $applicationFactory,
        );

        $application = $applicationFactory->create(
            registry: $registry,
        );

        $requestFactory = $container->get(
            ServerRequestFactoryInterface::class,
        );

        $this->assertInstanceOf(
            ServerRequestFactoryInterface::class,
            $requestFactory,
        );

        $request = $requestFactory->createServerRequest(
            'GET',
            $requestPath,
        );

        $response = $application->handle($request);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringStartsWith(
            'application/json',
            $response->getHeaderLine('Content-Type'),
        );

        $this->assertSame(
            '[]',
            (string) $response->getBody(),
        );
    }

    /**
     * Provides generated HTTP module configurations.
     *
     * Each dataset uses a unique module name to prevent
     * generated class declaration conflicts.
     *
     * @return iterable<string, array{string, bool, string, string}>
     */
    public static function httpModuleProvider(): iterable
    {
        yield 'explicit routing' => [
            'Sensor',
            false,
            'app.sensor',
            '/api/sensor',
        ];

        yield 'attribute-based routing' => [
            'Humidity',
            true,
            'app.humidity',
            '/api/humidity',
        ];
    }
}
