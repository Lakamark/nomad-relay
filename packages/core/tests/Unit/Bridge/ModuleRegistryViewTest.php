<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Bridge;

use NomadRelay\Bridge\ModuleRegistryView;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Tests\Fixtures\Modules\AnotherTestModule;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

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
     * Verifies that registry mutation operations are not publicly
     * accessible through the view.
     *
     * @param string $method Registry mutation method.
     */
    #[DataProvider('registryMutationMethodProvider')]
    public function testDoesNotExposeRegistryMutationMethods(
        string $method,
    ): void {
        $view = new ModuleRegistryView(new ModuleRegistry());

        $this->assertFalse(
            is_callable([$view, $method]),
            "The registry view must not expose the $method() method."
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

    /**
     * Provides registry operations that modify module registration
     * or activation state.
     *
     * @return iterable<string, array{string}>
     */
    public static function registryMutationMethodProvider(): iterable
    {
        yield 'register a module' => ['register'];

        yield 'unregister a module' => ['unregister'];

        yield 'enable a module' => ['enable'];

        yield 'disable a module' => ['disable'];
    }
}
