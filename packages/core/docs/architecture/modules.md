# Register and load modules

A module is an instantiable class implementing
`NomadRelay\Contracts\Module\ModuleInterface`. Its `load(): void` method
runs during kernel boot. A module can implement
`NomadRelay\Contracts\Routing\RoutesProviderInterface` to provide routes.
For attribute-based HTTP handlers, extend `AbstractHttpModule`. Its default
`load()` is empty and its `routes()` reads attributes from the instance.

Modules can also opt into automatic controller discovery through the
`DiscoverControllers` attribute. Core resolves eligible controllers
through the application container when their routes are collected.

See [Discover HTTP controllers](controller-discovery.md) for directory
conventions, dependency injection and configuration examples.

## Choose the active set

After creating the [greeting module](../getting-started.md), use this
configuration in an entry point with Composer autoloading available.

```php
use App\Modules\GreetingModule;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;

$registry = ModuleRegistry::fromDefinitions(
    definitions: [
        new ModuleDefinition(
            id: 'app.greeting',
            moduleClass: GreetingModule::class,
            origin: ModuleOrigin::Community,
        ),
    ],
    enabledModuleIds: ['app.greeting'],
);
```

Pass this registry to `ApplicationFactory::create($registry)`. Alternatively,
use `register()` and `enable()` on the registry resolved from the container.
Use the same registry when listing modules in a given process.

| Operation | Result |
| --- | --- |
| `register($definition)` | Adds a definition. A duplicate ID throws `DuplicateModuleIdentifierException`. |
| `find($id)` | Returns the definition or `null`. |
| `enable($id)` | Selects a registered ID. Unknown IDs throw `ModuleNotRegisteredException`. |
| `disable($id)` | Clears selection and keeps the definition. Unknown IDs are ignored. |
| `unregister($id)` | Removes a community definition and its selection. Built-in removal throws `BuiltInModuleRemovalException`. |
| `definitions()` and `enabledDefinitions()` | Return all or selected definitions in registration order. |

IDs have two segments separated by one dot. Each starts with a lowercase
ASCII letter and can contain lowercase letters, digits and hyphens.
`app.weather-station` is valid. `app.weather.station` is invalid as a
module ID. Route names follow a different convention.

## Resolution and initialization

1. `ModuleDefinition` checks the identifier, class contract and instantiability.
2. `ModuleLoaderFactory::create()` resolves each enabled class through PSR-11
   in registration order, regardless of the order of calls to `enable()`.
3. The loader retains the instances. Its `load()` calls each module in
   sequence and stops at the first failure.

```mermaid
flowchart TD
    Registered["Registered definitions"] --> Enabled{"Enabled at assembly?"}
    Enabled -->|No| Skip["Skip this definition"]
    Enabled -->|Yes| Resolve["Resolve the module through PSR-11"]
    Resolve --> Loader["Loader retains the instance"]
    Loader --> Boot["Kernel boot calls load()"]
    Loader --> Router["Router receives the module instance"]
    Router --> Routes["Collect module routes when needed"]
    Router --> OptIn{"Controller discovery enabled?"}
    OptIn -->|No| Ignore["Skip controller discovery"]
    OptIn -->|Yes| Discover["Discover eligible controllers"]
    Discover --> Controllers["Resolve controllers through PSR-11"]
    Controllers --> Attributes["Read controller route attributes"]
    Attributes --> Collection["Retain discovered routes"]
```

Keep constructors suitable for assembly. Put boot-specific initialization
in `load()`. A disabled module is skipped by the loader. Changing a registry
does not replace the modules in an existing loader. Create a new application
after changing the active set.

Module origin controls registry rules. All enabled code runs in the same
PHP process. Only load modules you trust.

## Module activation and controller discovery

Module activation and controller discovery are independent configuration
decisions.

Registering a module makes its definition available to the registry.
Enabling it allows the application to resolve and load the module.

The `DiscoverControllers` attribute enables controller discovery for
that module when the application collects controller routes.

| Module state | Discovery attribute | Controller discovery |
| --- | --- | --- |
| Disabled | Absent | Skipped |
| Disabled | Present | Skipped |
| Enabled | Absent | Skipped |
| Enabled | Present | Enabled |

A module can expose its own routes regardless of whether controller
discovery is enabled, provided the module itself is active.

Controller discovery does not register or enable modules automatically.

After changing the active module set, create a new application to
reflect the updated registry configuration.

[Application lifecycle](application.md) · [Route discovery](routing.md) · [File generator](generator.md)
