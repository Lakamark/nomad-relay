# Toolkit commands

NomadRelay Toolkit provides reusable console commands for
development, diagnostics and application administration.

Applications choose which commands to register and remain
responsible for their configuration and execution environment.

## Available commands

| Command | Purpose |
|---|---|
| [`diagnostic:run`](diagnostic-run.md) | Run registered diagnostics and report errors. |
| [`make:module`](make-module.md) | Generate standard and HTTP Community modules. |
| [`make:controller`](make-controller.md) | Add a controller or preview a new HTTP module and controller together. |

## Running commands

[Register both generators](../architecture/generator.md#register-both-commands)
to expose `make:module` and `make:controller` through Symfony Console.
Register [diagnostic:run](diagnostic-run.md) separately if the application
provides diagnostics.

The examples in this documentation assume that the application
provides a console entry point at `bin/console`.

```sh
php bin/console list
```

Display help for a specific command.

```sh
php bin/console diagnostic:run --help
php bin/console make:module --help
php bin/console make:controller --help
```

The console entry point and executable name may differ
between applications.

## Generation conventions

Generation commands use application-provided destination
directories and namespace mappings.

Review generated files before integrating them into an
application.

When available, use `--dry-run` to preview intended changes
before writing files.

## Related documentation

- [Toolkit overview](../../README.md)
- [Architecture](../architecture/README.md)
- [Module generation architecture](../architecture/generator.md)
