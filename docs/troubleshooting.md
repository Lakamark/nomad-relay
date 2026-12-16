# Troubleshooting

Start with the first failing step. The application resolves enabled modules
during assembly, before the HTTP pipeline can convert an exception to a
response.

## Installation or service resolution

- **Composer cannot find a stable release.** To try the alpha release, run
  `composer require lakamark/nomad-relay-core:0.1.0-alpha.2`.
  Keep your project's minimum stability unchanged.
- **Composer cannot find the local package.** From the application
  directory, check that `../nomad-relay-core/composer.json` exists and
  matches the [local repository configuration](installation.md#use-a-local-checkout).
  Run `composer validate` and, after installation, `composer check-platform-reqs --no-dev`.
- **Class missing.** Check the namespace, filename and directory case,
  especially when moving from Windows to Linux. Run `composer dump-autoload`
  after editing PSR-4 mappings.
- **An interface or scalar cannot be resolved.** Bind the interface to an
  implementation and provide constructor values by parameter name in the
  [shared bootstrap](architecture/container.md). Confirm that both entry
  points load that bootstrap.

## A module or route is missing

1. Inspect `$registry->find($id)`. A null result means the definition is
   missing. Register the definition before enabling it.
2. Check `$registry->isEnabled($id)`. After changing the selection, rebuild
   the application with that same registry.
3. If you registered [inspection commands](architecture/console.md), run
   `php bin/inspect.php module:list` and `php bin/inspect.php route:list`
   in the walkthrough project. Verify that HTTP and CLI use matching
   module definitions and application routes.

| Symptom | What to inspect |
| --- | --- |
| HTTP 404 | Compare the requested path with the route path. Check the module's route provider or attribute. |
| HTTP 405 | Read the `Allow` header and compare the request method with the declared methods. |
| Route conflict | Check duplicate names and paths that differ only by placeholder names. GET also covers HEAD. |
| Unknown command | Run `list` through the same executable. Check direct registration and any lazy loader aliases. |

## Boot failure or HTTP 500

Configure a PSR-3 logger before assembling the application. The default
null logger discards messages. Use the `X-Request-Id` response header when
present to locate `request_id` in the log context. Inspect the original
throwable under `exception`. Keep exception details out of public responses.

For explicit boot, inspect the previous exception on `ModuleLoadException`.
Correct the failing module and assemble a fresh application. A failed kernel
cannot boot again. See [lifecycle](architecture/application.md) and
[HTTP error handling](architecture/http.md).

## Module generation failed

Check the configured namespace, writable parent directory and template
location. Inspect the exact destination, including symbolic links. A
dangling link can occupy a path even when its target is absent. Use a
fresh destination to verify generation without disturbing existing files.
See [generator behavior](architecture/generator.md).

## The Windows lab prints an error

The logger scenario deliberately raises an exception. Expect HTTP 500,
one logged error and a successful test result. Confirm that the script
reports all five checks passed. For an actual failure, rerun the failing
script from the [generated consumer directory](../scripts/README.md#rerun-a-scenario).
