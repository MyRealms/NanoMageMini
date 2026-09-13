[CmdletBinding()]
param()

$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$sourceRoot = Join-Path $projectRoot "php_mini"
$outputRoot = Join-Path $projectRoot "php_mini_upload"

function Read-Utf8File([string]$Path) {
    return [System.IO.File]::ReadAllText($Path, [System.Text.Encoding]::UTF8)
}

function Write-Utf8File([string]$Path, [string]$Content) {
    $dir = Split-Path -Parent $Path
    if ($dir -and -not (Test-Path $dir)) {
        New-Item -ItemType Directory -Path $dir -Force | Out-Null
    }
    [System.IO.File]::WriteAllText($Path, $Content, (New-Object System.Text.UTF8Encoding($false)))
}

function Get-PhpBody([string]$Path) {
    $content = Read-Utf8File $Path
    $content = [regex]::Replace($content, '^\s*<\?php\s*', '', 'Singleline')
    $content = [regex]::Replace($content, "^\s*declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;\s*", '', 'Singleline')
    $content = [regex]::Replace($content, "^\s*require\s+__DIR__\s*\.\s*'/bootstrap\.php'\s*;\s*", '', 'Singleline')
    return $content.Trim()
}

function Join-TextFiles([string[]]$Paths, [string]$Separator = "`r`n`r`n") {
    return (($Paths | ForEach-Object { Read-Utf8File $_.Trim() }) -join $Separator).Trim() + "`r`n"
}

if (Test-Path $outputRoot) {
    Remove-Item $outputRoot -Recurse -Force
}

New-Item -ItemType Directory -Path $outputRoot -Force | Out-Null

$cssFiles = @(
    (Join-Path $sourceRoot "static/css/mini_base.css"),
    (Join-Path $sourceRoot "static/css/mini_login.css"),
    (Join-Path $sourceRoot "static/css/mini_desktop.css")
)

$jsFiles = @(
    (Join-Path $sourceRoot "static/js/mini_shared.js"),
    (Join-Path $sourceRoot "static/js/mini_login.js"),
    (Join-Path $sourceRoot "static/js/mini_desktop_core.js"),
    (Join-Path $sourceRoot "static/js/mini_desktop_settings.js"),
    (Join-Path $sourceRoot "static/js/mini_desktop_files.js"),
    (Join-Path $sourceRoot "static/js/mini_desktop_windows.js")
)

$combinedCss = Join-TextFiles $cssFiles
$combinedJs = Join-TextFiles $jsFiles
$combinedJs = $combinedJs.Replace("./api.php?action=", "./?route=api&action=")
$combinedJs = $combinedJs.Replace("./image.php?path=", "./?route=image&path=")
$combinedJs = $combinedJs.Replace("./download.php?path=", "./?route=download&path=")
$bootstrapBody = Get-PhpBody (Join-Path $sourceRoot "bootstrap.php")
$bootstrapBody = $bootstrapBody.Replace("./wallpaper.php?v=", "./?route=wallpaper&v=")
$apiBody = Get-PhpBody (Join-Path $sourceRoot "api.php")
$imageBody = Get-PhpBody (Join-Path $sourceRoot "image.php")
$downloadBody = Get-PhpBody (Join-Path $sourceRoot "download.php")
$wallpaperBody = Get-PhpBody (Join-Path $sourceRoot "wallpaper.php")
$indexBody = Get-PhpBody (Join-Path $sourceRoot "index.php")
$rootHtaccessBase64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes((Read-Utf8File (Join-Path $sourceRoot ".htaccess"))))
$storageHtaccessBase64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes((Read-Utf8File (Join-Path $sourceRoot "storage/.htaccess"))))

$loginCssBlock = @'
<link rel="stylesheet" href="./static/css/mini_base.css" />
      <link rel="stylesheet" href="./static/css/mini_login.css" />
'@
$desktopCssBlock = @'
<link rel="stylesheet" href="./static/css/mini_base.css" />
  <link rel="stylesheet" href="./static/css/mini_desktop.css" />
'@
$loginJsBlock = @'
<script src="./static/js/mini_shared.js" defer></script>
      <script src="./static/js/mini_login.js" defer></script>
'@
$desktopJsBlock = @'
<script src="./static/js/mini_shared.js" defer></script>
  <script src="./static/js/mini_desktop_core.js" defer></script>
  <script src="./static/js/mini_desktop_settings.js" defer></script>
  <script src="./static/js/mini_desktop_files.js" defer></script>
  <script src="./static/js/mini_desktop_windows.js" defer></script>
'@

$inlineCss = "<style>`r`n" + $combinedCss.Trim() + "`r`n</style>"
$inlineJs = "<script>`r`n" + $combinedJs.Trim() + "`r`n</script>"

$indexBody = $indexBody.Replace($loginCssBlock.Trim(), $inlineCss)
$indexBody = $indexBody.Replace($desktopCssBlock.Trim(), $inlineCss)
$indexBody = $indexBody.Replace($loginJsBlock.Trim(), $inlineJs)
$indexBody = $indexBody.Replace($desktopJsBlock.Trim(), $inlineJs)

$runtimeSetup = @'
function __mini_runtime_write(string $path, string $content): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    if (!is_file($path)) {
        @file_put_contents($path, $content, LOCK_EX);
    }
}

function __mini_runtime_bootstrap(): void
{
    $root = __DIR__;
    foreach ([$root . '/storage', $root . '/storage/users', $root . '/storage/wallpapers'] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    __mini_runtime_write($root . '/.htaccess', base64_decode('__ROOT_HTACCESS__'));
    __mini_runtime_write($root . '/storage/.htaccess', base64_decode('__STORAGE_HTACCESS__'));
}

__mini_runtime_bootstrap();
'@

$runtimeSetup = $runtimeSetup.Replace('__ROOT_HTACCESS__', $rootHtaccessBase64)
$runtimeSetup = $runtimeSetup.Replace('__STORAGE_HTACCESS__', $storageHtaccessBase64)

$combinedPhp = @'
<?php
declare(strict_types=1);

__RUNTIME_SETUP__

__BOOTSTRAP__

$__mini_route = (string) ($_GET['route'] ?? '');
if ($__mini_route === 'api') {
__API__
}
if ($__mini_route === 'image') {
__IMAGE__
}
if ($__mini_route === 'download') {
__DOWNLOAD__
}
if ($__mini_route === 'wallpaper') {
__WALLPAPER__
}

__INDEX__
'@

$combinedPhp = $combinedPhp.Replace('__RUNTIME_SETUP__', $runtimeSetup.Trim())
$combinedPhp = $combinedPhp.Replace('__BOOTSTRAP__', $bootstrapBody.Trim())
$combinedPhp = $combinedPhp.Replace('__API__', $apiBody.Trim())
$combinedPhp = $combinedPhp.Replace('__IMAGE__', $imageBody.Trim())
$combinedPhp = $combinedPhp.Replace('__DOWNLOAD__', $downloadBody.Trim())
$combinedPhp = $combinedPhp.Replace('__WALLPAPER__', $wallpaperBody.Trim())
$combinedPhp = $combinedPhp.Replace('__INDEX__', $indexBody.Trim())

Write-Utf8File (Join-Path $outputRoot "index.php") $combinedPhp

Write-Host "php_mini_upload hazir:"
Write-Host " - $outputRoot"
Write-Host " - index.php"
Write-Host " - tek yuklenecek dosya: index.php"
Write-Host " - ilk calismada storage/ ve .htaccess dosyalari otomatik olusur"
