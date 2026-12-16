# Install NomadRelay Core

> [!WARNING]
> **NomadRelay Core is in alpha.** We do not recommend using it in production.
> Public APIs and configuration may change without backward compatibility.
> If you deploy it, commit your application’s `composer.lock`, test updates in
> staging and keep the previous deployment available for rollback.

Use PHP `^8.4.1`, Composer and Git. Run `php -v` and `composer --version`
in the terminal that will run your application. Composer checks extensions
against the dependencies selected for your project.

## Choose a starting point

| Goal | Where to run Composer | Next step |
| --- | --- | --- |
| Try one HTTP route | A fresh Core checkout | [Run the single-file example](../README.md#try-a-route) |
| Build your own application | Your application directory | [Install the local library](getting-started.md#1-install-core-in-a-sibling-project) |
| Contribute to Core | The Core repository | [Run the development checks](#contribute-to-core) |

## Use a local checkout

From the parent directory where you want to work, run the following once.

```sh
git clone https://github.com/Lakamark/nomad-relay-core.git
mkdir dashboard
cd dashboard
```

Create the [walkthrough manifest](getting-started.md#1-install-core-in-a-sibling-project)
in this empty directory. It maps the sibling checkout to a local Composer
package. Then install the runtime dependencies.

```sh
composer install --no-dev
composer check-platform-reqs --no-dev
```

The example copies Core into the application's vendor directory.
If you edit the sibling checkout, run `composer reinstall lakamark/nomad-relay-core`
from the application to refresh that copy. Review dependency changes
separately if the package requirements changed.

## After a release is available on Packagist

For a new application, select a published version compatible with your PHP
runtime. Require `lakamark/nomad-relay-core` with an explicit version
constraint in the application manifest and keep its `App\\` PSR-4 mapping.
The walkthrough's `dev-local` label and path repository belong only to the
local setup. Follow the [pre-release guidance](public-api.md#before-a-stable-release)
when evaluating an alpha.

## Contribute to Core

From the Core repository root, install the development dependencies.

```sh
composer validate --strict
composer install
composer check-platform-reqs
composer check
```

See [testing](testing.md) for focused commands and the Windows consumer lab.
For installation failures, start with [troubleshooting](troubleshooting.md).
