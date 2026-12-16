#requires -Version 5.1

<#
.SYNOPSIS
    Creates and tests an isolated NomadRelay Core consumer application.
.DESCRIPTION
    Exports committed Core files and installs the package through a local
    Composer path repository without development dependencies.
    The five smoke tests use fixtures from the lab directory next to this
    script, including local fixture changes. The lab is kept for inspection.
.PARAMETER CorePath
    Core Git repository. Defaults to the parent of the scripts directory.
.PARAMETER Ref
    Branch, tag or commit to export. Defaults to HEAD.
.PARAMETER LabRoot
    Parent directory for new labs. Defaults to the temporary directory.
.EXAMPLE
    .\scripts\New-NomadRelayLab.ps1
.EXAMPLE
    .\scripts\New-NomadRelayLab.ps1 -Ref feat/container
.EXAMPLE
    .\scripts\New-NomadRelayLab.ps1 -Ref c653791 -LabRoot 'C:\Labs'
.NOTES
    Requires Git, PHP and Composer in PATH. Each run creates a new lab.
    Composer resolves dependencies afresh, so versions may vary.
#>
[CmdletBinding()]
param(
    [string]$CorePath = (Split-Path -Parent $PSScriptRoot),
    [string]$Ref = 'HEAD',
    [string]$LabRoot = $env:TEMP
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Invoke-LabCommand {
    param(
        [Parameter(Mandatory)]
        [string]$Program,

        [Parameter(Mandatory)]
        [string[]]$Arguments
    )

    & $Program @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "$Program $($Arguments -join ' ') failed (exit $LASTEXITCODE)."
    }
}

foreach ($tool in 'git', 'php', 'composer') {
    Get-Command $tool -ErrorAction Stop | Out-Null
}

$CorePath = (Resolve-Path -LiteralPath $CorePath).Path
$commit = Invoke-LabCommand git @(
    '-C', $CorePath, 'rev-parse', '--verify',
    '--end-of-options', ($Ref + '^{commit}')
)

if ($commit -notmatch '^(?:[0-9a-f]{40}|[0-9a-f]{64})$') {
    throw 'Invalid Git reference.'
}

$LabRoot = $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($LabRoot)
$lab = Join-Path $LabRoot ('nomadrelay-lab-' + [guid]::NewGuid())
$app = Join-Path $lab 'consumer'
$source = Join-Path $lab 'core'
$zip = Join-Path $lab 'core.zip'
$fixtures = Join-Path $PSScriptRoot 'lab'

Write-Host "Core commit: $commit"
Write-Host "Consumer: $app"
[System.IO.Directory]::CreateDirectory($app) | Out-Null

# Export only the package files required by the consumer.
Invoke-LabCommand git @(
    '-C', $CorePath, 'archive', '--format=zip',
    ('--output=' + $zip), $commit, '--',
    'composer.json', 'src', 'templates'
)

Expand-Archive -LiteralPath $zip -DestinationPath $source
$factory = Join-Path $source 'src\Container\ContainerFactory.php'
if (!(Test-Path -LiteralPath $factory -PathType Leaf)) {
    throw 'ContainerFactory is missing. Check -Ref.'
}

[System.IO.File]::WriteAllText(
    (Join-Path $lab 'commit.txt'),
    $commit,
    [System.Text.UTF8Encoding]::new($false)
)

# Copy the consumer fixtures before Composer builds its autoloader.
Copy-Item -LiteralPath (Join-Path $fixtures 'composer.json') -Destination $app
foreach ($directory in 'src', 'bin', 'bootstrap') {
    $path = Join-Path $fixtures $directory
    if (!(Test-Path -LiteralPath $path -PathType Container)) {
        throw "Missing lab fixture directory: $path"
    }

    Copy-Item -LiteralPath $path -Destination $app -Recurse -Force
}

Push-Location -LiteralPath $app
try {
    Invoke-LabCommand composer @('validate', '--strict')
    Invoke-LabCommand composer @(
        'install', '--no-dev', '--prefer-dist', '--optimize-autoloader',
        '--no-interaction', '--no-progress', '--no-plugins', '--no-scripts'
    )
    Invoke-LabCommand composer @('check-platform-reqs', '--no-dev')
    Invoke-LabCommand composer @('show', '--direct')

    Write-Host "`nRunning consumer smoke tests..." -ForegroundColor Cyan

    Write-Host "`n[1/5] Container"
    Invoke-LabCommand php @('bin/test-container.php')

    Write-Host "`n[2/5] Application service"
    Invoke-LabCommand php @('bin/test-service.php')

    Write-Host "`n[3/5] HTTP module"
    Invoke-LabCommand php @('bin/test-http.php')

    Write-Host "`n[4/5] Logger override"
    Invoke-LabCommand php @('bin/test-logger.php')

    Write-Host "`n[5/5] Console command"
    $output = Invoke-LabCommand php @(
        'bin/console.php', 'app:greet', 'Laka Mark'
    )
    $output | Write-Host
    if ($output -cnotcontains 'Hello Laka Mark, welcome to NomadeHome!') {
        throw 'Unexpected console greeting.'
    }

    Write-Host "`nAll 5 consumer smoke tests passed." -ForegroundColor Green
} finally {
    Pop-Location
}

Write-Host "Lab ready. Consumer directory: $app" -ForegroundColor Green
