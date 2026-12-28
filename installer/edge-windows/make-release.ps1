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
        $cache = Join-Path $env:LOCALAPPDATA 'ClinicOS\release-packages'
        New-Item -ItemType Directory -Force -Path $cache | Out-Null
        foreach ($name in $versions.Keys) {
            $package = $versions[$name]
            if (-not $package.Url -or -not $package.Sha256) { throw "Url/Sha256 untuk $name belum diisi di versions.psd1." }
            $file = "$name$([IO.Path]::GetExtension($package.Url))"
            # Verified downloads are kept between builds, so a flaky mirror (nssm.cc) only matters once per version.
            $cached = Join-Path $cache "$($package.Sha256.ToLower())-$file"
            foreach ($attempt in 1..3) {
                if ((Test-Path $cached) -and (Get-FileHash $cached -Algorithm SHA256).Hash -eq $package.Sha256.ToUpper()) { break }
                Write-Host "Mengunduh $name (percobaan $attempt) ..."
                try { Invoke-WebRequest -Uri $package.Url -OutFile $cached -UseBasicParsing } catch { Write-Warning $_.Exception.Message; Start-Sleep -Seconds 20 }
            }
            if (-not (Test-Path $cached) -or (Get-FileHash $cached -Algorithm SHA256).Hash -ne $package.Sha256.ToUpper()) {
                Remove-Item $cached -Force -ErrorAction SilentlyContinue
                throw "Unduhan $name gagal atau hash-nya tidak cocok dengan versions.psd1."
            }
            Copy-Item $cached (Join-Path $packages $file)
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
