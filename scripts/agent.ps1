# Installs or updates the Monitor Hub agent in one or more Laravel projects.
#   .\scripts\agent.ps1 D:\Shipping-ERP
#   .\scripts\agent.ps1 D:\carsale, D:\wa-queue
# The package is copied into <project>\packages\monitor, so it deploys with the project.
# Replaced files are moved to <project>\storage\app\monitor-backup-<time>, nothing is deleted.
param(
    [Parameter(Mandatory)] [string[]] $Project
)

$ErrorActionPreference = 'Stop'
$package = Join-Path $PSScriptRoot '..\packages\monitor' | Resolve-Path
$hub = Join-Path $PSScriptRoot '..\hub' | Resolve-Path

# The public key every site needs; creates the signing key on first use.
$keyLine = & php (Join-Path $hub 'artisan') hub:license-keys | Where-Object { $_ -match 'PUBLIC_KEY=' } | Select-Object -First 1
if (-not $keyLine) { throw 'Could not read the public key from the Hub.' }
$publicKey = $keyLine.Substring($keyLine.IndexOf('=') + 1).Trim()

function Edit-TextFile([string] $Path, [scriptblock] $Change) {
    $old = [IO.File]::ReadAllText($Path)
    $new = & $Change $old
    if ($new -ne $old) { [IO.File]::WriteAllText($Path, $new, [Text.UTF8Encoding]::new($false)) }
}

function Install-Agent([string] $Root) {
    $Root = (Resolve-Path $Root).Path
    foreach ($file in 'artisan', 'composer.json') {
        if (-not (Test-Path (Join-Path $Root $file))) { throw "$Root is not a Laravel project ($file is missing)." }
    }
    Write-Host "`n== $Root" -ForegroundColor Cyan

    $backup = Join-Path $Root ('storage\app\monitor-backup-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
    New-Item -ItemType Directory -Force $backup | Out-Null
    foreach ($file in 'composer.json', 'composer.lock', '.env', 'bootstrap\providers.php', 'config\app.php') {
        $source = Join-Path $Root $file
        if (Test-Path $source) { Copy-Item $source (Join-Path $backup ($file -replace '\\', '_')) }
    }

    # 1. Copy the package into the project.
    $target = Join-Path $Root 'packages\monitor'
    $installed = Test-Path (Join-Path $Root 'vendor\monitorhub\agent')
    if (Test-Path $target) { Move-Item $target (Join-Path $backup 'package-old') }
    New-Item -ItemType Directory -Force (Split-Path $target) | Out-Null
    Copy-Item $package $target -Recurse

    # 2. Composer. composer.json is restored if it fails.
    Push-Location $Root
    try {
        & php (Join-Path $PSScriptRoot 'agent-repo.php')
        if ($LASTEXITCODE -ne 0) { throw "Could not edit composer.json in $Root." }
        if ($installed) {
            & composer reinstall monitorhub/agent --no-interaction
        } else {
            & composer require 'monitorhub/agent:^1.0' --no-interaction
        }
        if ($LASTEXITCODE -ne 0) {
            Copy-Item (Join-Path $backup 'composer.json') composer.json -Force
            throw "Composer failed in $Root. composer.json was restored."
        }

        # 3. Retire the copied module, otherwise every route is registered twice.
        foreach ($file in 'bootstrap\providers.php', 'config\app.php') {
            $path = Join-Path $Root $file
            if (Test-Path $path) {
                Edit-TextFile $path { param($t) $t -replace '(?m)^.*App\\Monitor\\Providers\\MonitorServiceProvider.*\r?\n', '' }
            }
        }
        foreach ($old in 'app\Monitor', 'resources\views\monitor', 'tests\Feature\Monitor', 'tests\Unit\Monitor') {
            $path = Join-Path $Root $old
            if (Test-Path $path) { Move-Item $path (Join-Path $backup ($old -replace '\\', '_')) }
        }

        # 4. The public key.
        $envFile = Join-Path $Root '.env'
        if (Test-Path $envFile) {
            Edit-TextFile $envFile {
                param($t)
                if ($t -match '(?m)^MONITOR_HUB_PUBLIC_KEY=') { $t -replace '(?m)^MONITOR_HUB_PUBLIC_KEY=[^\r\n]*', "MONITOR_HUB_PUBLIC_KEY=$publicKey" }
                else { $t.TrimEnd() + "`n`nMONITOR_HUB_PUBLIC_KEY=$publicKey`n" }
            }
        }

        & composer dump-autoload --quiet
        & php artisan config:clear
        & php artisan route:clear

        $routes = & php artisan route:list --path=monitor/api | Out-String
        if ($routes -notmatch 'monitor/api/activation') { throw "Installed, but the agent routes are missing. Backup: $backup" }

        $leftovers = Get-ChildItem app, bootstrap\app.php, config, routes, tests -Recurse -Filter *.php -ErrorAction SilentlyContinue |
            Select-String -Pattern 'App\\Monitor\\' -List | ForEach-Object { $_.Path }
        if ($leftovers) {
            Write-Warning "These files still mention App\Monitor (the reference in bootstrap\app.php is harmless):"
            $leftovers | ForEach-Object { Write-Host "  $_" }
        }
        Write-Host "OK. Backup: $backup" -ForegroundColor Green
    }
    finally {
        Pop-Location
    }
}

foreach ($item in $Project) { Install-Agent $item }
Write-Host "`nNext: review 'git diff' in each project, then deploy it (on the server also set MONITOR_HUB_PUBLIC_KEY in .env)."
