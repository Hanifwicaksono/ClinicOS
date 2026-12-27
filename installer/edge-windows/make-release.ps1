<#
.SYNOPSIS
    Buat paket rilis PC cabang (zip) dari commit yang sedang di-checkout.

.DESCRIPTION
    Butuh git, composer, dan npm di mesin pembuat. Perubahan yang belum di-commit tidak ikut.
    Aset frontend dibangun untuk PC cabang: browser terhubung ke Reverb lewat alamat halaman itu sendiri.

.EXAMPLE
    .\installer\edge-windows\make-release.ps1 -Output C:\rilis\clinicos-edge.zip

.EXAMPLE
    .\installer\edge-windows\make-release.ps1 -Output C:\rilis\clinicos-edge.zip -Installer -CloudUrl https://clinicos.my.id
#>
param(
    [string]$Output = (Join-Path (Get-Location) 'clinicos-edge.zip'),
    # Also build ClinicOS-Cabang-Setup.exe (needs Inno Setup 6) next to the zip, pointing at this cloud.
    [switch]$Installer,
    [string]$CloudUrl,
    # Commit to package; defaults to the checked-out one. A test build can pass a snapshot commit of uncommitted work.
    [string]$Ref = 'HEAD'
)

$ErrorActionPreference = 'Stop'
# Windows PowerShell 5.1 turns any stderr line of composer/npm/git into a fatal error once output is captured;
# their exit codes are checked instead.
function Invoke-Native([scriptblock]$command) {
    $ErrorActionPreference = 'Continue'
    & $command 2>&1 | ForEach-Object { "$_" }
}
if ($Installer -and -not $CloudUrl.StartsWith('https://')) { throw '-Installer butuh -CloudUrl https://... (alamat cloud klinik).' }
$repo = (git rev-parse --show-toplevel).Trim()
$work = Join-Path $env:TEMP "clinicos-build-$(Get-Random)"
New-Item -ItemType Directory -Path $work | Out-Null

try {
    Invoke-Native { git -C $repo archive --format=zip -o (Join-Path $work 'source.zip') $Ref }
    if ($LASTEXITCODE -ne 0) { throw 'git archive gagal.' }
    $app = Join-Path $work 'app'
    Expand-Archive (Join-Path $work 'source.zip') $app

    Push-Location $app
    Invoke-Native { composer install --no-dev --optimize-autoloader --no-interaction --no-progress }
    if ($LASTEXITCODE -ne 0) { throw 'composer install gagal.' }
    $env:VITE_REVERB_APP_KEY = 'clinicos-edge'
    $env:VITE_REVERB_HOST = ''
    $env:VITE_REVERB_PORT = '80'
    $env:VITE_REVERB_SCHEME = 'http'
    Invoke-Native { npm ci --no-audit --no-fund }
    if ($LASTEXITCODE -ne 0) { throw 'npm ci gagal.' }
    Invoke-Native { npm run build }
    if ($LASTEXITCODE -ne 0) { throw 'npm run build gagal.' }
    Pop-Location

    # Shown to the owner on the cloud, so a PC on an old release is easy to spot.
    Set-Content (Join-Path $app 'RELEASE') (git -C $repo rev-parse --short $Ref).Trim() -Encoding ASCII
    Remove-Item (Join-Path $app 'node_modules') -Recurse -Force
    Remove-Item (Join-Path $app 'tests'), (Join-Path $app 'qa-audit') -Recurse -Force -ErrorAction SilentlyContinue
    if (Test-Path $Output) { Remove-Item $Output -Force }
    Compress-Archive -Path (Join-Path $app '*') -DestinationPath $Output
    Write-Host "Paket rilis: $Output ($(git -C $repo rev-parse --short $Ref))" -ForegroundColor Green

    if ($Installer) {
        $iscc = @("${env:ProgramFiles(x86)}\Inno Setup 6\ISCC.exe", "$env:ProgramFiles\Inno Setup 6\ISCC.exe", "$env:LOCALAPPDATA\Programs\Inno Setup 6\ISCC.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
        if (-not $iscc) { throw 'Inno Setup 6 belum terpasang di mesin ini (https://jrsoftware.org/isdl.php).' }

        # Installer scripts come from the same commit as the app, like the rest of the release.
        $scripts = Join-Path $app 'installer\edge-windows'
        $payload = Join-Path $work 'payload'
        $packages = Join-Path $payload 'packages'
        New-Item -ItemType Directory -Force -Path $packages | Out-Null
        $versions = Import-PowerShellDataFile (Join-Path $scripts 'versions.psd1')
        foreach ($name in $versions.Keys) {
            $package = $versions[$name]
            if (-not $package.Url -or -not $package.Sha256) { throw "Url/Sha256 untuk $name belum diisi di versions.psd1." }
            $zip = Join-Path $packages "$name$([IO.Path]::GetExtension($package.Url))"
            Write-Host "Mengunduh $name ..."
            Invoke-WebRequest -Uri $package.Url -OutFile $zip -UseBasicParsing
            if ((Get-FileHash $zip -Algorithm SHA256).Hash -ne $package.Sha256.ToUpper()) { throw "Hash $name tidak cocok dengan versions.psd1." }
        }
        Copy-Item (Join-Path $scripts 'install.ps1'), (Join-Path $scripts 'versions.psd1') $payload
        Copy-Item $Output (Join-Path $payload 'clinicos-edge.zip')

        $outputDir = Split-Path -Parent (Resolve-Path $Output)
        Invoke-Native { & $iscc "/DCloudUrl=$($CloudUrl.TrimEnd('/'))" "/DAppVersion=$((git -C $repo rev-parse --short $Ref).Trim())" "/DPayload=$payload" "/DOutputDir=$outputDir" (Join-Path $scripts 'clinicos-cabang.iss') }
        if ($LASTEXITCODE -ne 0) { throw 'Inno Setup gagal membuat installer.' }
        Write-Host "Installer: $(Join-Path $outputDir 'ClinicOS-Cabang-Setup.exe')" -ForegroundColor Green
    }
}
finally {
    Remove-Item Env:VITE_REVERB_* -ErrorAction SilentlyContinue
    Remove-Item $work -Recurse -Force -ErrorAction SilentlyContinue
}
