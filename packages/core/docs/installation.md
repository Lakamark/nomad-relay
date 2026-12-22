# Install NomadRelay Core

> [!WARNING]
> **NomadRelay Core is in alpha.** We do not recommend using it in production.
> Public APIs and configuration may change without backward compatibility.
> If you deploy it, commit your application’s `composer.lock`, test updates in
> staging and keep the previous deployment available for rollback.

## Install from Packagist

Use PHP `^8.4.1` and Composer. In your application directory, run

```sh
composer require lakamark/nomad-relay-core:0.1.0-alpha.3
composer check-platform-reqs --no-dev
composer show lakamark/nomad-relay-core
```

Check that Composer lists `v0.1.0-alpha.3`. The explicit version allows this
alpha while keeping the default stability setting for other packages.
Review [available versions](https://packagist.org/packages/lakamark/nomad-relay-core) and the
[upgrade guidance](public-api.md#review-an-upgrade) before changing the constraint.

Try [one HTTP route](../README.md#try-a-route) in the same directory.
For a new project with its own services, follow the
[HTTP and console walkthrough](getting-started.md).

## Use a local checkout

To test local Core changes, start from the parent directory for both projects.
This alternative requires Git.

```sh
git clone https://github.com/Lakamark/nomad-relay-core.git
mkdir dashboard
cd dashboard
```

Save this as `composer.json` inside `dashboard`. The `dev-local` version
exists only in this path repository.

```json
{
    "name": "example/dashboard",
    "type": "project",
    "repositories": [
        {
            "type": "path",
            "url": "../nomad-relay-core",
            "options": {
                "symlink": false,
                "versions": { "lakamark/nomad-relay-core": "dev-local" }
            }
        }
    ],
    "require": {
        "php": "^8.4.1",
        "lakamark/nomad-relay-core": "dev-local"
    },
    "autoload": { "psr-4": { "App\\": "src/" } }
}
```

```sh
composer install --no-dev
composer check-platform-reqs --no-dev
```

The example copies Core into the application's vendor directory.
If you edit the sibling checkout, run `composer reinstall lakamark/nomad-relay-core`
from the application to refresh that copy. Review dependency changes
separately if the package requirements changed.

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
