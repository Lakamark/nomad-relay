# make:module

Generate a Community module for a NomadRelay application.

The command supports standard modules, HTTP modules with
explicit route registration and HTTP modules using PHP
route attributes.

Generated modules remain editable application code.

## Requirements

- A NomadRelay application with Core and Toolkit installed.
- A registered `MakeModuleCommand` instance.
- A configured destination directory and base namespace.
- A compatible Composer PSR-4 autoload mapping.

See the [module generation architecture](../architecture/generator.md)
for command registration and configuration.

## Usage

```sh
php bin/console make:module <name> [options]
```

Display the command help.

```sh
php bin/console make:module --help
```

The examples below assume the following application configuration.

| Setting | Value |
|---|---|
| Console entry point | `bin/console` |
| Base directory | `src/Modules` |
| Base namespace | `App\Modules` |

Actual paths and namespaces depend on the application configuration.

## Arguments

| Argument | Required | Description |
|---|---|---|
| `name` | Yes | Module name without the `Module` suffix. |

## Options

| Option | Description |
|---|---|
| `--http` | Generate an HTTP module and its controller. |
| `--attributes` | Enable attribute-based route discovery. Requires `--http`. |
| `--dry-run` | Render and preview generated files without writing them. |

## Supported generation modes

| Options | Module | Controller | Routing |
|---|---|---|---|
| None | Yes | No | None |
| `--http` | Yes | Yes | Explicit |
| `--http --attributes` | Yes | Yes | Attributes |

The `--dry-run` option can be combined with any valid mode.

## Naming conventions

Module names must begin with an uppercase ASCII letter and
contain only ASCII letters and digits.

Use PascalCase for consistency.

### Valid names

- `Weather`
- `UserProfile`
- `Dashboard`
- `Sensor2`

### Invalid names

- `weather`
- `user-profile`
- `User_Profile`
- `2Sensor`
- `CON`
- `COM1`

Reserved device names are rejected to improve filesystem
portability.

The generator appends the `Module` and `Controller` suffixes
automatically.

## Generate a standard module

```sh
php bin/console make:module Weather
```

Generated file:

```text
src/Modules/
└── Weather/
    └── WeatherModule.php
```

The generated class implements `ModuleInterface`.

Use its `load()` method for initialization performed during
the application kernel boot process.

Standard modules do not declare HTTP routes by default.

## Generate an HTTP module

```sh
php bin/console make:module Weather --http
```

Generated files:

```text
src/Modules/
└── Weather/
    ├── WeatherModule.php
    └── Controller/
        └── WeatherController.php
```

The generated module implements `ModuleInterface` and
`RoutesProviderInterface`.

The controller is injected through the module constructor.

### Explicit route registration

The module declares its routes through the `routes()` method.

```php
public function routes(): iterable
{
    yield new RouteDefinition(
        name: 'weather.index',
        path: '/api/weather',
        methods: ['GET'],
        handler: $this->controller->index(...),
    );
}
```

The controller handles the incoming HTTP request.

```php
public function index(Request $request): JsonResponse
{
    return new JsonResponse([]);
}
```

The generated endpoint provides a starting point for
application-specific behavior.

## Generate an attribute-based HTTP module

```sh
php bin/console make:module Weather --http --attributes
```

This mode generates the same directory structure as an
HTTP module with explicit route registration.

The generated module extends `AbstractHttpModule`.

The controller declares its routes using PHP attributes.

```php
use NomadRelay\Attribute\Routing\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

#[Route(
    name: 'weather.index',
    path: '/api/weather',
    methods: ['GET'],
)]
public function index(Request $request): JsonResponse
{
    return new JsonResponse([]);
}
```

### Route discovery

The generated module discovers route attributes declared
on both the module and its injected controller.

```php
public function routes(): iterable
{
    yield from parent::routes();
    yield from AttributeRouteReader::read($this->controller);
}
```

Applications may add attributed handlers directly to the
module or to its controller.

Route names must remain unique. Routes with equivalent paths
and overlapping HTTP methods must not conflict.

### Route handler requirements

Attribute-based route handlers must:

- Be public instance methods.
- Accept exactly one non-nullable Symfony `Request` parameter.
- Return a non-nullable Symfony `Response` or a subclass.
- Avoid variadic and reference parameters.

See the [Core routing documentation](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/routing.md)
for additional routing rules.

## Default HTTP endpoint

Both HTTP generation modes expose the same default endpoint.

| Property | Value |
|---|---|
| Module | `Weather` |
| Route name | `weather.index` |
| HTTP method | `GET` |
| Path | `/api/weather` |
| Controller method | `index()` |
| Response status | `200 OK` |
| Content type | `application/json` |
| Response body | `[]` |

Route names and paths use the lowercase module name.

| Module | Route name | HTTP path |
|---|---|---|
| `Weather` | `weather.index` | `/api/weather` |
| `Dashboard` | `dashboard.index` | `/api/dashboard` |
| `UserProfile` | `userprofile.index` | `/api/userprofile` |

Generated routes can be customized after generation.

## Preview generated files

Use `--dry-run` to inspect the intended destinations before
creating files.

```sh
php bin/console make:module Weather --http --dry-run
```

Example output with abbreviated paths:

```text
[OK] Would generate:

 * src/Modules/Weather/WeatherModule.php
 * src/Modules/Weather/Controller/WeatherController.php
```

Attribute-based generation can also be previewed.

```sh
php bin/console make:module Weather --http --attributes --dry-run
```

Dry-run mode:

- Validates generation arguments.
- Resolves and renders the required templates.
- Lists the intended destination paths.
- Does not create files or directories.

A successful preview does not guarantee that a subsequent
write will succeed.

Destination collisions are checked. Filesystem permissions are
not checked by the batch writer during a dry run.

## Dependency injection

Generated HTTP modules receive their controllers through
constructor injection.

```php
public function __construct(
    private readonly WeatherController $controller,
) {
}
```

The NomadRelay Core container uses PHP-DI and supports
autowiring of concrete classes.

Applications can extend generated controllers with additional
constructor dependencies.

```php
public function __construct(
    private readonly WeatherService $service,
) {
}
```

The application must provide compatible service definitions
for interfaces, scalar constructor arguments and dependencies
that cannot be resolved automatically.

Service classes and their configuration are not generated
by this command.

See the [Core container documentation](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/container.md).

## Register and enable the module

Generating a module does not automatically register or
enable it in the application.

Ensure that Composer can autoload the generated classes.

The following example assumes that `App\` maps to `src/`.

```php
use App\Modules\Weather\WeatherModule;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;

$registry = ModuleRegistry::fromDefinitions(
    definitions: [
        new ModuleDefinition(
            id: 'app.weather',
            moduleClass: WeatherModule::class,
            origin: ModuleOrigin::Community,
        ),
    ],
    enabledModuleIds: [
        'app.weather',
    ],
);
```

Pass the registry to the application factory during bootstrap.

```php
use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;

$container = new ContainerFactory()->create();

$application = $container
    ->get(ApplicationFactory::class)
    ->create(registry: $registry);
```

Integrate the module definition into the existing application
registry when other modules are already registered.

See the [Core module documentation](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/architecture/modules.md).

## Filesystem protection

The generator renders the requested files before delegating
filesystem operations to the generated file writer.

Before writing a batch, the writer checks for:

- Existing destination files or directories.
- Symbolic links at destination paths, including dangling links.
- Duplicate destination paths.
- Equivalent canonical destination paths.
- Duplicate canonical paths differing only by ASCII letter case.

Original destination paths are preserved during file creation.

The Core file generator creates missing parent directories
and uses exclusive file creation to protect existing files.

There is currently no overwrite option.

### Limitations

Batch generation does not provide transactional or atomic
filesystem operations.

A failure during writing may leave previously generated files
or newly created directories in place.

The generator does not provide filesystem isolation or
protection against concurrent path replacement.

Parent symbolic links and directory junctions may redirect
filesystem operations.

Use trusted templates and destination directories. Review
generated files before committing them.

## Exit codes

| Code | Symfony constant | Meaning |
|---|---|---|
| `0` | `Command::SUCCESS` | Generation or preview completed successfully. |
| `1` | `Command::FAILURE` | A handled filesystem or template error occurred. |
| `2` | `Command::INVALID` | Invalid generation arguments or incompatible options. |

## Troubleshooting

### The destination already exists

Review the existing files and choose a different module name
or destination when appropriate.

Existing files are protected against accidental overwriting.

### Attribute-based generation fails

Ensure that both HTTP options are supplied.

```sh
php bin/console make:module Weather --http --attributes
```

Using `--attributes` without `--http` is invalid.

### The generated module cannot be loaded

Verify the following:

- Composer PSR-4 mappings.
- Generated namespaces.
- Module registration.
- Module activation.
- Constructor dependencies.

### The generated endpoint returns 404

Verify that the module is enabled and that the application
uses the updated module registry.

Check the generated route path and HTTP method.

### Generation succeeds but the application behavior is unchanged

The generator creates source files only.

Application registration, configuration and bootstrap remain
under the application's control.

## Related documentation

- [Command overview](README.md)
- [Module generation architecture](../architecture/generator.md)
- [Toolkit overview](../../README.md)
- [NomadRelay Core](https://github.com/Lakamark/nomad-relay-core)

## Add another controller

Use [make:controller](make-controller.md) to generate an additional
controller. The module's route provider stays unchanged. Register the
new action explicitly before trying to reach it over HTTP.
