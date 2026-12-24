<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Module;

use NomadRelay\Toolkit\Generator\Module\ModuleGenerationContext;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;
use NomadRelay\Toolkit\Tests\Support\Trait\GenerationPathProviderTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the generation context of Community modules.
 *
 * Verifies template selection, destination paths and template
 * variables independently of filesystem operations.
 */
final class ModuleGenerationContextTest extends TestCase
{
    use GenerationPathProviderTrait;

    /**
     * Verifies that the appropriate module template is selected
     * according to the generation options.
     */
    #[DataProvider('templateProvider')]
    public function testReturnsModuleTemplate(
        ModuleGenerationOptions $options,
        string $expectedTemplate,
    ): void {
        $context = new ModuleGenerationContext(
            moduleName: 'Weather',
            baseDirectory: 'src/Modules',
            baseNamespace: 'App\\Modules',
            options: $options,
        );

        $this->assertSame(
            $expectedTemplate,
            $context->template(),
        );
    }

    /**
     * Provides supported module generation modes and their
     * corresponding Twig templates.
     *
     * @return iterable<string, array{ModuleGenerationOptions, string}>
     */
    public static function templateProvider(): iterable
    {
        yield 'standard module' => [
            new ModuleGenerationOptions(),
            'Module.php.twig',
        ];

        yield 'HTTP module' => [
            new ModuleGenerationOptions(
                http: true,
            ),
            'HttpModule.php.twig',
        ];

        yield 'attribute-based HTTP module' => [
            new ModuleGenerationOptions(
                http: true,
                attributes: true,
            ),
            'AttributeHttpModule.php.twig',
        ];

        yield 'standard module in dry-run mode' => [
            new ModuleGenerationOptions(
                dryRun: true,
            ),
            'Module.php.twig',
        ];

        yield 'HTTP module in dry-run mode' => [
            new ModuleGenerationOptions(
                dryRun: true,
                http: true,
            ),
            'HttpModule.php.twig',
        ];

        yield 'attribute-based HTTP module in dry-run mode' => [
            new ModuleGenerationOptions(
                dryRun: true,
                http: true,
                attributes: true,
            ),
            'AttributeHttpModule.php.twig',
        ];
    }

    /**
     * Verifies module destinations across supported directory formats.
     */
    #[DataProvider('baseDirectoryProvider')]
    public function testReturnsModuleDestination(
        string $baseDirectory,
        string $expectedDirectory,
    ): void {
        $context = new ModuleGenerationContext(
            moduleName: 'Weather',
            baseDirectory: $baseDirectory,
            baseNamespace: 'App\\Modules',
        );

        $this->assertSame(
            $expectedDirectory . '/Weather/WeatherModule.php',
            $context->destination(),
        );
    }

    /**
     * Verifies that all generation modes provide consistent
     * module template variables.
     */
    #[DataProvider('templateProvider')]
    public function testReturnsTemplateVariables(
        ModuleGenerationOptions $options,
        string $expectedTemplate,
    ): void {
        $context = new ModuleGenerationContext(
            moduleName: 'Weather',
            baseDirectory: 'src/Modules',
            baseNamespace: 'App\\Modules\\Community',
            options: $options,
        );

        $this->assertSame(
            [
                'namespace' => 'App\\Modules\\Community\\Weather',
                'className' => 'WeatherModule',
                'moduleName' => 'Weather',
            ],
            $context->variables(),
        );
    }
}
