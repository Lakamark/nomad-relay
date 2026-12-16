# Register and load modules

A module is an instantiable class implementing
`NomadRelay\Contracts\Module\ModuleInterface`. Its `load(): void` method
runs during kernel boot. A module can implement
`NomadRelay\Contracts\Routing\RoutesProviderInterface` to provide routes.
For attribute-based HTTP handlers, extend `AbstractHttpModule`. Its default
`load()` is empty and its `routes()` reads attributes from the instance.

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
    Loader --> Router["Router receives the same instance at assembly"]
    Router --> Routes["Read routes when needed from route providers"]
```

Keep constructors suitable for assembly. Put boot-specific initialization
in `load()`. A disabled module is skipped by the loader. Changing a registry
does not replace the modules in an existing loader. Create a new application
after changing the active set.

Module origin controls registry rules. All enabled code runs in the same
PHP process. Only load modules you trust.

[Application lifecycle](application.md) · [Route discovery](routing.md) · [Module generator](generator.md)
