<#
.SYNOPSIS
    Buat paket rilis PC cabang (zip) dari commit yang sedang di-checkout.

.DESCRIPTION
    Butuh git, composer, dan npm di mesin pembuat. Perubahan yang belum di-commit tidak ikut.
    Aset frontend dibangun untuk PC cabang: browser terhubung ke Reverb lewat alamat halaman itu sendiri.

.EXAMPLE
    .\installer\edge-windows\make-release.ps1 -Output C:\rilis\clinicos-edge.zip
#>
param([string]$Output = (Join-Path (Get-Location) 'clinicos-edge.zip'))

$ErrorActionPreference = 'Stop'
$repo = (git rev-parse --show-toplevel).Trim()
$work = Join-Path $env:TEMP "clinicos-build-$(Get-Random)"
New-Item -ItemType Directory -Path $work | Out-Null

try {
    git -C $repo archive --format=zip -o (Join-Path $work 'source.zip') HEAD
    if ($LASTEXITCODE -ne 0) { throw 'git archive gagal.' }
    $app = Join-Path $work 'app'
    Expand-Archive (Join-Path $work 'source.zip') $app

    Push-Location $app
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress
    if ($LASTEXITCODE -ne 0) { throw 'composer install gagal.' }
    $env:VITE_REVERB_APP_KEY = 'clinicos-edge'
    $env:VITE_REVERB_HOST = ''
    $env:VITE_REVERB_PORT = '80'
    $env:VITE_REVERB_SCHEME = 'http'
    npm ci --no-audit --no-fund
    if ($LASTEXITCODE -ne 0) { throw 'npm ci gagal.' }
    npm run build
    if ($LASTEXITCODE -ne 0) { throw 'npm run build gagal.' }
    Pop-Location

    Remove-Item (Join-Path $app 'node_modules') -Recurse -Force
    Remove-Item (Join-Path $app 'tests'), (Join-Path $app 'qa-audit') -Recurse -Force -ErrorAction SilentlyContinue
    if (Test-Path $Output) { Remove-Item $Output -Force }
    Compress-Archive -Path (Join-Path $app '*') -DestinationPath $Output
    Write-Host "Paket rilis: $Output ($(git -C $repo rev-parse --short HEAD))" -ForegroundColor Green
}
finally {
    Remove-Item Env:VITE_REVERB_* -ErrorAction SilentlyContinue
    Remove-Item $work -Recurse -Force -ErrorAction SilentlyContinue
}
