$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
$pluginMainFile = Join-Path $repoRoot 'plugin.php'

if (-not (Test-Path $pluginMainFile)) {
    throw "plugin.php not found at: $pluginMainFile"
}

$pluginSlug = 'ai-provider-for-google'
$versionLine = Select-String -Path $pluginMainFile -Pattern '^\s*\*\s*Version:\s*(.+)\s*$' | Select-Object -First 1
if (-not $versionLine) {
    throw 'Failed to detect plugin version from plugin.php header.'
}
$version = $versionLine.Matches[0].Groups[1].Value.Trim()

$distRoot = Join-Path $repoRoot 'dist'
$packageDir = Join-Path $distRoot $pluginSlug
$zipPath = Join-Path $distRoot "$pluginSlug-$version.zip"

if (Test-Path $distRoot) {
    Remove-Item -Recurse -Force $distRoot
}
New-Item -ItemType Directory -Path $packageDir | Out-Null

$excludeNames = @(
    '.git',
    '.github',
    '.gitattributes',
    '.gitignore',
    '.distignore',
    '.wordpress-org',
    'composer.json',
    'composer.lock',
    'phpcs.xml.dist',
    'phpstan.neon.dist',
    'vendor',
    'dist',
    'scripts',
    'simple-alt-text-rewriter'
)

Get-ChildItem -LiteralPath $repoRoot -Force | Where-Object {
    $excludeNames -notcontains $_.Name
} | ForEach-Object {
    Copy-Item -LiteralPath $_.FullName -Destination $packageDir -Recurse -Force
}

Compress-Archive -Path $packageDir -DestinationPath $zipPath -CompressionLevel Optimal

Write-Host "Built ZIP: $zipPath"
