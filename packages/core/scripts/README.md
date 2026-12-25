# NomadRelay Core consumer lab

Use this lab to check that a separate PHP application can install a committed
revision of NomadRelay Core and use its public services without development
dependencies. The fixtures belong to the lab. Applications can choose their
own directory layout and bootstrap conventions.

[PowerShell script](New-NomadRelayLab.ps1) · [Consumer manifest](lab/composer.json) · [Shared bootstrap](lab/bootstrap/container.php)

For the developer tutorial, see [one service, two entry points](../docs/getting-started.md).
For the repository test suite, see [testing Core](../docs/testing.md).

## Run the lab

Use Windows PowerShell 5.1 with Git, Composer and PHP on your PATH.
The consumer requires PHP `^8.4.1` and the extensions required by the
resolved packages. Run these commands from the Core repository root.

```powershell
.\scripts\New-NomadRelayLab.ps1
Get-Help .\scripts\New-NomadRelayLab.ps1 -Detailed
```

The script prints the Core commit and the generated consumer directory.
It stops on the first failed command or assertion. A successful run prints
`All 6 consumer smoke tests passed.`

| Parameter | Default | Purpose |
| --- | --- | --- |
| `-CorePath` | Parent of the scripts directory | Select a local Core Git repository. |
| `-Ref` | `HEAD` | Select a local Git revision with the current distribution layout. |
| `-LabRoot` | `$env:TEMP` | Choose the parent directory for a new lab. |

To test a specific revision and keep the lab outside the temporary directory, run

```powershell
.\scripts\New-NomadRelayLab.ps1 -Ref 46d2342 -LabRoot 'C:\Labs'
```

## Run the lab from the monorepo

When running the lab from the NomadRelay monorepo, select the
repository root explicitly and provide an extracted Core commit
with the standalone distribution layout.

From the monorepo root, replace the placeholder with the extracted
Core commit produced by NomadeDist.

```powershell
$coreCommit = '<extracted-core-commit>'

.\packages\core\scripts\New-NomadRelayLab.ps1 `
    -CorePath (Get-Location).Path `
    -Ref $coreCommit
```

The selected revision must contain the Core package at its root.
A regular monorepo commit contains the package under `packages/core`
and cannot be used directly with this archive layout.

The consumer fixtures are loaded from the working directory alongside
the lab script, allowing maintainers to test local fixture changes
against a committed distribution revision.

## What the tests verify

| Scenario | Expected behavior |
| --- | --- |
| Container | Ten services resolve to the expected types. The PSR-11 entry returns the container itself. |
| Application service | The greeting includes the configured application name. |
| HTTP module | An in-process GET request to `/api/greeting` returns HTTP 200 and the expected greeting. |
| Controller discovery | Two controllers are discovered through `#[DiscoverControllers]`. Both endpoints return HTTP 200 with the expected JSON responses. Constructor injection resolves the shared application service. |
| Logger override | An intentional exception returns HTTP 500 and the shared application logger records exactly one error. |
| Console | `app:greet Alex` exits successfully and prints the expected greeting. |

The error message in the fifth scenario is expected. No web server or
database is required. The HTTP, controller discovery, logger and console
scripts each load `bootstrap/container.php` in a separate PHP process.

## Which files are tested

The script exports the full selected commit to `core.zip` using Git export
rules and extracts a reference copy into `core/`. It records the Git hash in `commit.txt` at the lab
root. Use that file to identify the revision under test.

The consumer uses the current files in `scripts/lab/` beside the running
script, including uncommitted edits. Changing `-Ref` only changes the Core
export. Commit Core changes before testing them with the default settings.

The script adds a local ZIP repository definition to the generated manifest.
Composer installs the archive and audits the locked runtime dependencies.
The lab compares each installed Core file with its extracted counterpart.
Each new consumer resolves dependencies and creates its own `composer.lock`.
Versions can vary between runs. Keep the generated lock file when reporting
a failure.

## Rerun a scenario

Copy the consumer directory printed by the script into the prompt.

```powershell
$consumer = Read-Host 'Consumer directory'

Push-Location -LiteralPath $consumer -ErrorAction Stop

try {
    php bin/test-http.php
    php bin/test-controller-discovery.php
    php bin/console.php app:greet Lily
} finally {
    Pop-Location
}
```

Edits in the generated consumer stay in that copy. To keep a fixture change,
apply it under `scripts/lab/` and run the lab again.

## Change a scenario

Edit the source fixture and rerun the script from the repository root.

| Entry point | What to change |
| --- | --- |
| [Container](lab/bin/test-container.php) | Service resolution checks |
| [Service](lab/bin/test-service.php) | Application-specific definitions |
| [HTTP](lab/bin/test-http.php) | Module registration and response assertions |
| [Logger](lab/bin/test-logger.php) | Intentional failure and logger identity checks |
| [Console](lab/bin/console.php) | Command registration. The script checks the greeting and process exit code. |
| [Controller discovery](lab/bin/test-controller-discovery.php) | Automatic controller discovery, dependency injection and JSON response assertions |

See the [expected archive layout](../docs/testing.md#test-the-package-as-a-consumer).

## Cleanup

Each run leaves a separate lab directory on disk. After saving any work,
inspect the parent of the generated consumer and preview its removal.

```powershell
$lab = Split-Path -Parent $consumer
Get-ChildItem -LiteralPath $lab
Remove-Item -LiteralPath $lab -Recurse -WhatIf
```

Verify that the preview targets only the intended `nomadrelay-lab-<guid>`
directory. Remove `-WhatIf` to delete that lab.
