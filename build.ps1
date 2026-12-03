param(
    [string]$Php82,
    [string]$PhpBuild,
    [string]$Composer,
    [string]$Scoper
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression,System.IO.Compression.FileSystem
$releases = Join-Path $PSScriptRoot 'release'
$stage = Join-Path ([System.IO.Path]::GetTempPath()) ('woopanel-build-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Force $releases,$stage | Out-Null
$selected = @('invoices')
foreach ($kind in $selected) {
    $name = "woopanel-$kind"
    $source = $PSScriptRoot
    $target = Join-Path $stage $name
    New-Item -ItemType Directory $target | Out-Null
    foreach ($item in @("$name.php", 'assets', 'src', 'views')) {
        Copy-Item -LiteralPath (Join-Path $source $item) -Destination $target -Recurse
    }

    if ($kind -eq 'invoices') {
        if (!$Php82 -or !$PhpBuild -or !$Composer -or !$Scoper) {
            throw 'Invoice builds require PHP 8.2, a build PHP executable, Composer PHAR and the PHP-Scoper executable paths.'
        }
        & $Php82 $Composer "--working-dir=$source" install --no-dev --prefer-dist --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Composer could not install the PDF dependencies.' }
        $vendor = Join-Path $source 'vendor'
        $scoped = Join-Path $target 'pdf-vendor'
        $scopeConfig = Join-Path $source 'build\scoper.inc.php'
        & $PhpBuild -d memory_limit=768M $Scoper add-prefix "--working-dir=$vendor" "--output-dir=$scoped" "--config=$scopeConfig" --stop-on-failure --no-interaction --quiet
        if ($LASTEXITCODE -ne 0) { throw 'PHP-Scoper could not isolate the PDF dependencies.' }
        $mpdf = Join-Path $vendor 'mpdf\mpdf'
        $pdfMpdf = Join-Path $scoped 'mpdf\mpdf'
        $fonts = Join-Path $pdfMpdf 'ttfonts'
        New-Item -ItemType Directory $fonts | Out-Null
        Copy-Item -LiteralPath (Join-Path $mpdf 'ttfonts\DejaVuSans.ttf') -Destination $fonts
        Get-ChildItem (Join-Path $mpdf 'ttfonts') -File | Where-Object Name -Match 'dejavu.*(license|copyright|info)|^license.*dejavu' |
            Copy-Item -Destination $fonts
        Get-ChildItem (Join-Path $mpdf 'data') -Recurse -File | Where-Object Extension -NE '.php' | ForEach-Object {
            $relative = $_.FullName.Substring($mpdf.Length + 1)
            $dataFile = Join-Path $pdfMpdf $relative
            New-Item -ItemType Directory -Force (Split-Path $dataFile) | Out-Null
            Copy-Item -LiteralPath $_.FullName -Destination $dataFile
        }
        foreach ($package in @('mpdf/mpdf','mpdf/psr-http-message-shim','mpdf/psr-log-aware-trait',
            'myclabs/deep-copy','psr/http-message','psr/log','setasign/fpdi')) {
            Get-ChildItem (Join-Path $vendor $package) -File | Where-Object Name -Match '^(license|copying)' |
                Copy-Item -Destination (Join-Path $scoped $package)
        }
        Copy-Item -LiteralPath (Join-Path $source 'build\pdf-autoload.php') -Destination (Join-Path $scoped 'autoload.php')
    }

    $builtZip = Join-Path $stage "$name.zip"
    $archive = [System.IO.Compression.ZipFile]::Open($builtZip, [System.IO.Compression.ZipArchiveMode]::Create)
    try {
        Get-ChildItem -LiteralPath $target -Recurse -File | ForEach-Object {
            $relative = $_.FullName.Substring($target.Length + 1).Replace('\', '/')
            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $_.FullName, "$name/$relative",
                [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null
        }
    } finally {
        $archive.Dispose()
    }

    $zip = Join-Path $releases "$name.zip"
    Copy-Item -LiteralPath $builtZip -Destination $zip -Force
    Write-Output $zip
}
