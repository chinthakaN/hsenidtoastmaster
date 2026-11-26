# Builds dist\toastmasters-site.zip for upload to cPanel.
# The zip holds the site at its root plus install\*.sql, with config.live.php packed as config.php.
# Usage:  powershell -ExecutionPolicy Bypass -File build.ps1
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$dist = Join-Path $root 'dist'
$zipPath = Join-Path $dist 'toastmasters-site.zip'
$live = Join-Path $root 'config.live.php'

if (-not (Test-Path $live)) { throw "config.live.php is missing. Copy config.sample.php to config.live.php and enter the live database details." }
New-Item -ItemType Directory -Force $dist | Out-Null
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }

Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem

$include = @('index.php', '.htaccess', 'app', 'assets', 'install', 'uploads\.htaccess', 'uploads\.gitkeep')
$files = foreach ($item in $include) {
    $p = Join-Path $root $item
    if (Test-Path $p -PathType Container) { Get-ChildItem $p -Recurse -File -Force } else { Get-Item $p -Force }
}

$zip = [System.IO.Compression.ZipFile]::Open($zipPath, 'Create')
try {
    foreach ($f in $files) {
        # Forward slashes so Linux/cPanel extracts folders correctly
        $entry = $f.FullName.Substring($root.Length + 1).Replace('\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $f.FullName, $entry, 'Optimal') | Out-Null
    }
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $live, 'config.php', 'Optimal') | Out-Null
} finally {
    $zip.Dispose()
}
$count = $files.Count + 1
Write-Host "Built $zipPath ($count files)"
