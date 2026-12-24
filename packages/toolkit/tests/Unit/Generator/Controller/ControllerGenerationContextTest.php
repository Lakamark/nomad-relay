<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Controller;

use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationContext;
use NomadRelay\Toolkit\Tests\Support\Trait\GenerationPathProviderTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the generation context of HTTP controllers.
 *
 * Verifies template selection, destination paths and
 * template variables independently of filesystem operations.
 */
final class ControllerGenerationContextTest extends TestCase
{
    use GenerationPathProviderTrait;

    /**
     * Verifies that an additional controller uses the
     * bundled HTTP controller template.
     */
    public function testReturnsControllerTemplate(): void
    {
        $context = new ControllerGenerationContext(
            moduleName: 'Weather',
            controllerName: 'Forecast',
            baseDirectory: 'src/Modules',
            baseNamespace: 'App\\Modules',
            attributes: true,
            primary: false,
        );

        $this->assertSame(
            'HttpController.php.twig',
            $context->template(),
        );
    }

    /**
     * Verifies controller destinations across supported directory formats.
     */
    #[DataProvider('baseDirectoryProvider')]
    public function testReturnsControllerDestination(
        string $baseDirectory,
        string $expectedDirectory,
    ): void {
        $context = new ControllerGenerationContext(
            moduleName: 'Weather',
            controllerName: 'Forecast',
            baseDirectory: $baseDirectory,
            baseNamespace: 'App\\Modules',
        );

        $this->assertSame(
            $expectedDirectory . '/Weather/Controller/ForecastController.php',
            $context->destination(),
        );
    }

    /**
     * Verifies that the controller generation context provides
     * the expected template variables and routing conventions.
     */
    #[DataProvider('templateVariablesProvider')]
    public function testReturnsTemplateVariables(
        string $controllerName,
        bool $primary,
        bool $attributes,
        string $expectedRouteName,
        string $expectedRoutePath,
    ): void {
        $context = new ControllerGenerationContext(
            moduleName: 'Weather',
            controllerName: $controllerName,
            baseDirectory: 'src/Modules',
            baseNamespace: 'App\\Modules',
            attributes: $attributes,
            primary: $primary,
        );

        $this->assertSame(
            [
                'namespace' => 'App\\Modules\\Weather',
                'moduleName' => 'Weather',
                'className' => $controllerName . 'Controller',
                'attributes' => $attributes,
                'routeName' => $expectedRouteName,
                'routePath' => $expectedRoutePath,
            ],
            $context->variables(),
        );
    }

    /**
     * Provides primary and additional controller configurations
     * with their expected routing conventions.
     *
     * @return iterable<string, array{string, bool, bool, string, string}>
     */
    public static function templateVariablesProvider(): iterable
    {
        yield 'primary controller without attributes' => [
            'Weather',
            true,
            false,
            'weather.index',
            '/api/weather',
        ];

        yield 'primary controller with attributes' => [
            'Weather',
            true,
            true,
            'weather.index',
            '/api/weather',
        ];

        yield 'additional controller without attributes' => [
            'Forecast',
            false,
            false,
            'weather.forecast.index',
            '/api/weather/forecast',
        ];

        yield 'additional controller with attributes' => [
            'Forecast',
            false,
            true,
            'weather.forecast.index',
            '/api/weather/forecast',
        ];
    }
}
