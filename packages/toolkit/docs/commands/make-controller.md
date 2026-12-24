# Generate a Community controller

Use `make:controller` to add a controller without editing an existing module.
The examples assume an application console and a PSR-4 mapping for its module directory.

```sh
php bin/console make:controller Forecast --module=Weather
php bin/console make:controller Forecast --module=Weather --attributes
php bin/console make:controller Forecast --module=Weather --dry-run
php bin/console make:controller Forecast --module=Weather --attributes --dry-run
```

Choose one invocation. Supply the class stem without the `Controller` suffix.
The required `--module` option names the target explicitly. Use `Weather`,
without the `Module` suffix. Both names must start with an uppercase letter.

| Input | Effect |
|---|---|
| `Forecast` | Generates `Weather/Controller/ForecastController.php` under the configured root. |
| `--module=Weather` | Looks for `Weather/WeatherModule.php` without executing its code. |
| `--attributes` | Adds a GET route attribute to the generated action. |
| `--dry-run` | Validates, renders, checks collisions and lists paths without writing. |
| `--no-interaction` | Disables the offer to create a missing module. |

## Missing module

The interactive prompt defaults to **no**. Accepting creates an HTTP module,
its primary controller and the requested additional controller in one batch.
If you request `Weather` in a new `Weather` module, the primary controller
already satisfies the request. The wizard generates it once.

The command forwards the routing and preview flags to the entire batch.
Decline to keep the filesystem unchanged and see manual commands.
For example, to create an attribute-based module and an additional controller, run:

```sh
php bin/console make:module Weather --http --attributes
php bin/console make:controller Forecast --module=Weather --attributes
```

A preview of the first command leaves the module absent. Use the interactive
controller preview to check the combined batch without creating a module.

## Routing and registration

| Controller | Attribute name | GET path |
|---|---|---|
| WeatherController | `weather.index` | `/api/weather` |
| ForecastController | `weather.forecast.index` | `/api/weather/forecast` |
| HistoryController | `weather.history.index` | `/api/weather/history` |

The generated action returns a JSON array (`[]`). PHP-DI can resolve
autoloadable controllers. The bundled attribute module reads its primary
controller only. Adding a controller does **not** expose a new endpoint.

To expose an attributed controller, inject it into your application's route
provider and include `yield from AttributeRouteReader::read($this->forecast);`
in its `routes()` method. Import `NomadRelay\Routing\AttributeRouteReader`.
For explicit routing, register a `RouteDefinition` for the action.
Register and enable new modules through the application's loader.

## Register both commands

In the application console, after loading Composer and defining `$root`:

```php
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeControllerCommand;
use NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Toolkit\Console\Wizard\ControllerWizard;
use NomadRelay\Toolkit\Console\Wizard\ModuleWizard;
use NomadRelay\Toolkit\Generator\Controller\ControllerGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$directory = $root . '/src/Modules';
$namespace = 'App\\Modules';
$twig = new Environment(
    new FilesystemLoader($root . '/vendor/lakamark/nomad-relay-toolkit/templates/module'),
    ['autoescape' => false, 'strict_variables' => true],
);
$modules = new ModuleGenerator(new FileGenerator(), $twig);
$moduleWizard = new ModuleWizard($modules);
$wizard = new ControllerWizard(new ControllerGenerator(new FileGenerator(), $twig), $moduleWizard);
$console = new ConsoleFactory()->create('Dashboard', '0.1.0', commands: [
    new MakeModuleCommand($modules, $directory, $namespace),
    new MakeControllerCommand($wizard, $directory, $namespace),
]);
$console->run();
```

## Installer integration

After configuring the loader, an installer can use the same services directly.
Pass its Symfony input and style objects, configured root and namespace.

```php
$result = $moduleWizard->run($input, $io, 'Weather', $directory, $namespace);
if ($result !== null) {
    $paths = $result->paths();
}
```

Omit module options to ask about HTTP and attribute routing. Pass a
`ModuleGenerationOptions` object to reuse existing choices. Confirmation still
defaults to no. For unattended installation, call the generators explicitly.
`ControllerWizard::run()` accepts the input, style, controller name, module name,
directory, namespace and `ControllerGenerationOptions`. It returns paths or
`null` when a missing module cannot be created. Generation exceptions propagate
to the installer. Neither wizard terminates the process.

## Exit codes and failure handling

| Code | Meaning |
|---|---|
| 0 | Generated or previewed successfully. |
| 1 | Template, collision or write failure. |
| 2 | Invalid generation input, missing target or declined module creation. |

Symfony may reject malformed syntax before the command executes.
All templates and destination conflicts are checked before the first write.
Permissions, concurrent changes and disk failures can still interrupt writing.
Review partial files before retrying. There is no automatic rollback.

See [generator architecture](../architecture/generator.md) and
[make:module](make-module.md).
