<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Tests\Unit\Generator\Controller;

use NomadRelay\Toolkit\Generator\Controller\ControllerGenerationContext;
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
     * Verifies that controller destination paths are constructed
     * consistently across supported directory formats.
     */
    #[DataProvider('destinationProvider')]
    public function testReturnsControllerDestination(
        string $baseDirectory,
        string $expectedPath,
    ): void {
        $context = new ControllerGenerationContext(
            moduleName: 'Weather',
            controllerName: 'Forecast',
            baseDirectory: $baseDirectory,
            baseNamespace: 'App\\Modules',
        );

        $this->assertSame(
            $expectedPath,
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
     * Provides base directories and expected controller destinations.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function destinationProvider(): iterable
    {
        yield 'relative directory' => [
            'src/Modules',
            'src/Modules/Weather/Controller/ForecastController.php',
        ];

        yield 'absolute Unix directory' => [
            '/var/www/src/Modules',
            '/var/www/src/Modules/Weather/Controller/ForecastController.php',
        ];

        yield 'absolute Windows directory' => [
            'C:\\Projects\\App\\Modules',
            'C:/Projects/App/Modules/Weather/Controller/ForecastController.php',
        ];

        yield 'trailing separator' => [
            'src/Modules/',
            'src/Modules/Weather/Controller/ForecastController.php',
        ];

        yield 'directory containing spaces' => [
            'My Project/src/Modules',
            'My Project/src/Modules/Weather/Controller/ForecastController.php',
        ];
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
