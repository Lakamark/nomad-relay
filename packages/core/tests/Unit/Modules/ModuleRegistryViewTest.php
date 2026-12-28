<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Modules;

use NomadRelay\Modules\ModuleRegistryView;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\AnotherTestModule;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Verifies read-only access to the application module registry.
 */
#[CoversClass(ModuleRegistryView::class)]
final class ModuleRegistryViewTest extends TestCase
{
    /**
     * Verifies that the view exposes the current activation state
     * of registered modules.
     */
    public function testReflectsModuleActivationState(): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.weather',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = new ModuleRegistry();
        $registry->register($definition);

        $view = new ModuleRegistryView($registry);

        $this->assertFalse($view->isEnabled($definition->id));

        $registry->enable($definition->id);

        $this->assertTrue($view->isEnabled($definition->id));

        $registry->disable($definition->id);

        $this->assertFalse($view->isEnabled($definition->id));
    }

    /**
     * Verifies that an unknown module identifier returns null.
     */
    public function testReturnsNullForUnknownModule(): void
    {
        $view = new ModuleRegistryView(new ModuleRegistry());

        $this->assertNull($view->find('lakamark.unknown'));
    }

    /**
     * Verifies that an empty registry exposes no module definitions.
     */
    public function testReturnsEmptyDefinitionListsForEmptyRegistry(): void
    {
        $view = new ModuleRegistryView(new ModuleRegistry());

        $this->assertSame([], $view->definitions());
        $this->assertSame([], $view->enabledDefinitions());
    }

    /**
     * Verifies that the view preserves registration order and reflects
     * activation changes made through the original registry.
     */
    public function testReflectsRegisteredAndEnabledDefinitions(): void
    {
        $weather = new ModuleDefinition(
            id: 'lakamark.weather',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $clock = new ModuleDefinition(
            id: 'lakamark.clock',
            moduleClass: AnotherTestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            [$weather, $clock],
            [$clock->id],
        );

        $view = new ModuleRegistryView($registry);

        $this->assertSame(
            [$weather, $clock],
            $view->definitions()
        );

        $this->assertSame(
            [$clock],
            $view->enabledDefinitions()
        );

        $registry->enable($weather->id);

        $this->assertSame(
            [$weather, $clock],
            $view->enabledDefinitions()
        );

        $registry->disable($clock->id);

        $this->assertSame(
            [$weather],
            $view->enabledDefinitions()
        );

        $this->assertSame(
            [$weather, $clock],
            $view->definitions()
        );
    }

    /**
     * Verifies that the view does not expose its internal registry
     * or other state through public properties.
     */
    public function testDoesNotExposePublicProperties(): void
    {
        $reflection = new ReflectionClass(ModuleRegistryView::class);

        $this->assertSame(
            [],
            $reflection->getProperties(ReflectionProperty::IS_PUBLIC),
            'The registry view must not expose public properties.'
        );
    }

    /**
     * Verifies that the public API remains limited to the constructor
     * and supported module inspection operations.
     */
    public function testExposesOnlyReadOnlyOperations(): void
    {
        $reflection = new ReflectionClass(ModuleRegistryView::class);

        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

        $actual = array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            $methods,
        );

        sort($actual);

        $this->assertSame(
            [
                '__construct',
                'definitions',
                'enabledDefinitions',
                'find',
                'isEnabled',
            ],
            $actual,
            'The registry view must only expose supported read-only operations.'
        );
    }

    /**
     * Verifies that registered module definitions remain accessible
     * regardless of their activation state.
     *
     * @param bool $enabled Initial module activation state.
     */
    #[DataProvider('moduleActivationStateProvider')]
    public function testFindsRegisteredModule(bool $enabled): void
    {
        $definition = new ModuleDefinition(
            id: 'lakamark.weather',
            moduleClass: TestModule::class,
            origin: ModuleOrigin::Community,
        );

        $registry = ModuleRegistry::fromDefinitions(
            [$definition],
            $enabled ? [$definition->id] : [],
        );

        $view = new ModuleRegistryView($registry);

        $this->assertSame(
            $definition,
            $view->find($definition->id)
        );
    }

    /**
     * Provides the supported module activation states.
     *
     * @return iterable<string, array{bool}>
     */
    public static function moduleActivationStateProvider(): iterable
    {
        yield 'enabled module' => [true];

        yield 'disabled module' => [false];
    }
}
