#Requires -Version 5.1
<#
.SYNOPSIS
    Builds a distributable KMD Agency release package (M17).

.DESCRIPTION
    Produces a versioned zip containing exactly what a customer needs to
    deploy KMD Agency: application source, production-only Composer
    dependencies, compiled frontend assets, and release documentation.
    Never touches the working repository in place — everything happens
    in a temporary staging copy, so this is safe to run against an
    active development checkout.

    Excludes: .git, node_modules, dev-only vendor packages, .env and any
    local secrets, local databases, storage runtime files (logs, framework
    cache, compiled views), tests, IDE config, and internal-only assets
    (design-reference/, M0-ARCHITECTURE.md) that a customer package has no
    use for. Laravel's required empty-directory structure (storage/*,
    bootstrap/cache) is preserved via their existing .gitignore placeholders
    rather than being dropped.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts/build-release.ps1
#>

$ErrorActionPreference = 'Stop'

$RepoRoot = (Resolve-Path "$PSScriptRoot/..").Path
Set-Location $RepoRoot

# The single authoritative version (config/app.php reads APP_VERSION,
# defaulting to 1.0.0) — read from .env if present, else the same default.
$version = '1.0.0'
if (Test-Path "$RepoRoot/.env") {
    $envLine = Select-String -Path "$RepoRoot/.env" -Pattern '^APP_VERSION=' -ErrorAction SilentlyContinue
    if ($envLine) {
        $version = ($envLine.Line -split '=', 2)[1].Trim()
    }
}

$packageName = "kmd-agency-$version"
$stagingRoot = Join-Path $env:TEMP "kmd-agency-release"
$stagingDir = Join-Path $stagingRoot $packageName
$outputDir = Join-Path $RepoRoot "release"
$zipPath = Join-Path $outputDir "$packageName.zip"

Write-Host "==> Building KMD Agency release $version" -ForegroundColor Cyan

# --- 1. Clean staging area -------------------------------------------------
if (Test-Path $stagingRoot) { Remove-Item $stagingRoot -Recurse -Force }
New-Item -ItemType Directory -Path $stagingDir -Force | Out-Null
New-Item -ItemType Directory -Path $outputDir -Force | Out-Null

# --- 2. Copy the repo into staging, excluding dev-only paths --------------
Write-Host "==> Copying application source (excluding dev artifacts)..." -ForegroundColor Cyan

$excludeDirs = @(
    '.git', 'node_modules', 'vendor', 'tests', 'design-reference',
    'release', '.github', '.vscode', '.idea', '.zed', '.cursor', '.nova',
    # Runtime-generated content, not source — a dev machine's cache
    # entries, sessions, compiled views, uploaded media, and private
    # files must never ship in a customer package (M17 release audit:
    # this exact gap let a real dev database and real session files
    # leak into the first packaging run). Recreated empty in step 5.
    'storage\framework\cache', 'storage\framework\sessions',
    'storage\framework\testing', 'storage\framework\views',
    'storage\app\public', 'storage\app\private', 'storage\logs',
    'bootstrap\cache',
    # public/storage is a symlink on a real dev machine (created by
    # `storage:link`), pointing at storage/app/public. Robocopy doesn't
    # copy a symlink as a symlink — it dereferences it and copies the
    # *real target's contents*, which silently baked a dev machine's own
    # uploaded media into every shipped release as a real, static
    # directory (a real, confirmed bug: customers got a frozen snapshot
    # of someone else's test uploads that new uploads could never
    # reach, since Laravel writes to storage/app/public, not here).
    # Excluded entirely — the installer now creates this symlink itself
    # (InstallationService::ensureStorageLinkExists()), so nothing needs
    # to ship for it at all.
    'public\storage'
)
$robocopyExcludeDirs = $excludeDirs | ForEach-Object { Join-Path $RepoRoot $_ }

# /E = recurse including empty dirs, /XD = exclude dirs, /XF = exclude files.
# Robocopy's own exit codes 0-7 all mean "success" (8+ is a real failure).
robocopy $RepoRoot $stagingDir /E `
    /XD $robocopyExcludeDirs `
    /XF '.env' '.env.backup' '.env.production' '.phpunit.result.cache' 'M0-ARCHITECTURE.md' '*.log' '*.sqlite' '*.sqlite3' `
    /NFL /NDL /NJH /NJS | Out-Null
if ($LASTEXITCODE -ge 8) {
    throw "robocopy failed with exit code $LASTEXITCODE"
}

# Composer's post-autoload-dump runs `artisan package:discover`, which
# needs bootstrap/cache to already exist and be writable — step 2 excluded
# it entirely, so create it now, before composer ever runs. (The full
# wipe-and-recreate pass in step 5 is still what guarantees the final
# package ships clean; this is only about not making composer error out.)
New-Item -ItemType Directory -Path (Join-Path $stagingDir 'bootstrap/cache') -Force | Out-Null

# --- 3. Production-only Composer dependencies ------------------------------
Write-Host "==> Installing production Composer dependencies..." -ForegroundColor Cyan
Push-Location $stagingDir
composer install --no-dev --optimize-autoloader --no-interaction
Pop-Location

# --- 4. Compiled frontend assets -------------------------------------------
# Built once in the real working tree (needs devDependencies: Vite,
# Tailwind, etc.) and copied in, rather than reinstalling node_modules
# inside staging just to throw it away immediately after.
Write-Host "==> Building production frontend assets..." -ForegroundColor Cyan
Push-Location $RepoRoot
npm run build
Pop-Location

if (Test-Path (Join-Path $stagingDir 'public/build')) {
    Remove-Item (Join-Path $stagingDir 'public/build') -Recurse -Force
}
Copy-Item (Join-Path $RepoRoot 'public/build') (Join-Path $stagingDir 'public/build') -Recurse

# --- 5. Re-lock down Laravel's required runtime structure ------------------
# Composer's post-autoload-dump runs `artisan package:discover`, which
# boots the framework — that alone is enough to write a fresh
# storage/logs/laravel.log and recreate other runtime directories inside
# staging (confirmed by a real packaging run: step 3 alone produced a log
# file and Laravel wrote its own cache entries before this step ever ran).
# So this isn't just "create if missing" — it unconditionally wipes the
# *contents* of every runtime directory and recreates it empty, run last,
# right before zipping, so nothing any earlier step wrote can survive into
# the package regardless of execution order.
$requiredDirs = @(
    'storage/app/public', 'storage/app/private', 'storage/framework/cache/data',
    'storage/framework/sessions', 'storage/framework/testing/disks', 'storage/framework/views',
    'storage/logs', 'bootstrap/cache'
)
foreach ($dir in $requiredDirs) {
    $path = Join-Path $stagingDir $dir
    if (Test-Path $path) { Remove-Item $path -Recurse -Force }
    New-Item -ItemType Directory -Path $path -Force | Out-Null
}

# Anything else under storage/ that isn't part of the known-safe list above
# (e.g. storage/inertia-devtools — a debug-mode-only request/response
# history the Inertia devtools package writes locally) is, by definition,
# something this script didn't anticipate and therefore can't vouch for.
# Remove it outright rather than silently ship an unknown dev artifact.
$knownStorageDirs = @('app', 'framework', 'logs')
$storagePath = Join-Path $stagingDir 'storage'
if (Test-Path $storagePath) {
    Get-ChildItem -Path $storagePath -Directory | Where-Object { $_.Name -notin $knownStorageDirs } | ForEach-Object {
        Write-Host "    Removing unexpected storage/$($_.Name) (dev-only artifact)" -ForegroundColor Yellow
        Remove-Item $_.FullName -Recurse -Force
    }
}

# --- 6. Release documentation ----------------------------------------------
Write-Host "==> Including release documentation..." -ForegroundColor Cyan
foreach ($doc in @('CHANGELOG.md', 'RELEASE.md', 'docs/DEPLOYMENT.md', 'docs/QUICK-START.md', 'docs/BACKUP-AND-UPDATES.md', 'docs/KMD-Agency-Packaging-and-Installation-Guide.pdf')) {
    $src = Join-Path $RepoRoot $doc
    if (Test-Path $src) {
        $dest = Join-Path $stagingDir $doc
        New-Item -ItemType Directory -Path (Split-Path $dest) -Force | Out-Null
        Copy-Item $src $dest -Force
    }
}

# --- 7. Zip it up -----------------------------------------------------------
# Deliberately NOT Compress-Archive: on Windows PowerShell it writes zip
# entry names with backslash path separators baked in as literal
# characters instead of normalizing to the forward slashes the ZIP format
# actually requires. Windows Explorer tolerates this and hides the bug,
# but 7-Zip, PHP's ZipArchive, `unzip`, and most non-Windows tools do not
# — they show a single mangled filename like "app\Http\Controllers\..."
# instead of real nested folders (a real, confirmed bug from this
# script's first release build, not a hypothetical). Building the archive
# entry-by-entry via System.IO.Compression.ZipArchive and normalizing
# every path to "/" guarantees a spec-compliant zip regardless of which
# tool a customer opens it with.
Write-Host "==> Creating $packageName.zip..." -ForegroundColor Cyan
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$zipStream = [System.IO.File]::Open($zipPath, [System.IO.FileMode]::Create)
$archive = New-Object System.IO.Compression.ZipArchive($zipStream, [System.IO.Compression.ZipArchiveMode]::Create)
try {
    $stagingPrefixLength = $stagingDir.Length + 1

    # A directory with zero files anywhere in its own subtree (e.g. the
    # empty bootstrap/cache, storage/framework/sessions, etc. this script
    # deliberately ships empty) produces no file entries at all — nothing
    # would ever create it on extraction. This is exactly what broke a
    # real deployment: bootstrap/cache silently never existed in the
    # shipped zip, and Laravel cannot boot without it. Explicit trailing-
    # slash directory entries fix that; only added where truly needed
    # (a directory that already contains a file gets created implicitly
    # when that file's entry is extracted, so this only targets empty ones).
    Get-ChildItem -Path $stagingDir -Recurse -Directory | ForEach-Object {
        $hasAnyFile = (Get-ChildItem -Path $_.FullName -Recurse -File -ErrorAction SilentlyContinue | Select-Object -First 1) -ne $null
        if (-not $hasAnyFile) {
            $dirEntryName = $_.FullName.Substring($stagingPrefixLength).Replace('\', '/') + '/'
            $archive.CreateEntry($dirEntryName) | Out-Null
        }
    }

    Get-ChildItem -Path $stagingDir -Recurse -File | ForEach-Object {
        $entryName = $_.FullName.Substring($stagingPrefixLength).Replace('\', '/')
        $entry = $archive.CreateEntry($entryName, [System.IO.Compression.CompressionLevel]::Optimal)
        $entryStream = $entry.Open()
        try {
            $fileStream = [System.IO.File]::OpenRead($_.FullName)
            try { $fileStream.CopyTo($entryStream) } finally { $fileStream.Close() }
        } finally {
            $entryStream.Close()
        }
    }
} finally {
    $archive.Dispose()
    $zipStream.Close()
}

Remove-Item $stagingRoot -Recurse -Force

$sizeMb = [math]::Round((Get-Item $zipPath).Length / 1MB, 1)
Write-Host "==> Done: release/$packageName.zip ($sizeMb MB)" -ForegroundColor Green
