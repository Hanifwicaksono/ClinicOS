#Requires -RunAsAdministrator
<#
.SYNOPSIS
    Pasang atau perbarui ClinicOS di PC cabang (Edge Node) Windows.

.DESCRIPTION
    Pemasangan pertama: unduh PHP, MariaDB, Caddy, dan NSSM (dicek SHA-256 dari versions.psd1), pasang
    aplikasi dari paket rilis, buat database lokal, lalu daftarkan layanan Windows yang menyala otomatis saat
    PC hidup. Tanpa -ActivationCode, installer membuka halaman "Hubungkan PC ini" agar owner login dan memilih
    cabang. Dengan -ActivationCode (kode dari halaman Mode offline), PC langsung terhubung tanpa login.

    Menjalankan ulang dengan paket rilis baru = pembaruan: database dicadangkan dulu, .env dan storage
    dipertahankan, lalu migrasi dijalankan.

.EXAMPLE
    .\install.ps1 -AppZip .\clinicos-edge.zip -CloudUrl https://clinicos.id

.EXAMPLE
    .\install.ps1 -AppZip .\clinicos-edge.zip -CloudUrl https://clinicos.id -ActivationCode ABCD-2345

.EXAMPLE
    .\install.ps1 -AppZip .\clinicos-edge-baru.zip
#>
param(
    [Parameter(Mandatory = $true)][string]$AppZip,
    [string]$CloudUrl,
    [string]$ActivationCode,
    [string]$InstallDir = 'C:\ClinicOS',
    [ValidateRange(1, 16)][int]$PhpWorkers = 4,
    # Rename this PC to CLINICOS so other Windows computers on the LAN can open http://clinicos (needs a restart; tablets often cannot use it).
    [switch]$NameClinicos
)

$ErrorActionPreference = 'Stop'
# The one-file installer shows "!!!" lines to the owner when the installation stops.
trap { Write-Host "!!! $($_.Exception.Message)"; break }
$ProgressPreference = 'SilentlyContinue'

$runtime = Join-Path $InstallDir 'runtime'
$appDir = Join-Path $InstallDir 'app'
$configDir = Join-Path $InstallDir 'config'
$logDir = Join-Path $InstallDir 'logs'
$downloads = Join-Path $InstallDir 'downloads'
$envFile = Join-Path $appDir '.env'
$isUpdate = Test-Path $envFile
$appServices = @('ClinicOS-Web', 'ClinicOS-Queue', 'ClinicOS-Scheduler', 'ClinicOS-Reverb') + (0..($PhpWorkers - 1) | ForEach-Object { "ClinicOS-PHP-$_" })

# The one-file installer reads "==> [NN%]" lines to move its progress bar.
function Write-Step([string]$message, [int]$percent) { Write-Host "`n==> [$percent%] $message" -ForegroundColor Cyan }

function New-Secret([int]$length = 40) {
    $alphabet = [char[]]'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'
    $bytes = New-Object byte[] $length
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    -join ($bytes | ForEach-Object { $alphabet[$_ % $alphabet.Length] })
}

# Path of a verified package file: bundled with the one-file installer, or downloaded for a bare script run.
function Get-PackageFile([string]$name) {
    $package = $versions[$name]
    if (-not $package.Url -or -not $package.Sha256) {
        throw "Url/Sha256 untuk $name belum diisi di versions.psd1."
    }

    # The one-file installer brings the packages along; only a bare script run downloads them.
    $file = "$name$([IO.Path]::GetExtension($package.Url))"
    $bundled = Join-Path $PSScriptRoot "packages\$file"
    $zip = if (Test-Path $bundled) { $bundled } else { Join-Path $downloads $file }
    if (-not (Test-Path $zip) -or (Get-FileHash $zip -Algorithm SHA256).Hash -ne $package.Sha256.ToUpper()) {
        Write-Host "Mengunduh $name ..."
        Invoke-WebRequest -Uri $package.Url -OutFile $zip -UseBasicParsing
    }

    if ((Get-FileHash $zip -Algorithm SHA256).Hash -ne $package.Sha256.ToUpper()) {
        if ($zip -ne $bundled) { Remove-Item $zip -Force }
        throw "Hash $name tidak cocok dengan versions.psd1. Unduhan ditolak."
    }

    $zip
}

function Get-Package([string]$name) {
    $zip = Get-PackageFile $name
    $target = Join-Path $runtime $name
    if (Test-Path $target) { Remove-Item $target -Recurse -Force }
    Expand-Archive -Path $zip -DestinationPath $target
    $target
}

function Find-Exe([string]$root, [string]$name) {
    $exe = Get-ChildItem -Path $root -Filter $name -Recurse | Where-Object { $_.FullName -notmatch '\\win32\\' } | Select-Object -First 1
    if (-not $exe) { throw "$name tidak ditemukan di $root." }
    $exe.FullName
}

function Set-EnvValue([string]$key, [string]$value) {
    $line = if ($value -match '[\s#"]') { "$key=`"$value`"" } else { "$key=$value" }
    $content = Get-Content $envFile -Raw
    if ($content -match "(?m)^$([regex]::Escape($key))=.*$") {
        $content = [regex]::Replace($content, "(?m)^$([regex]::Escape($key))=.*$", { param($m) $line })
    } else {
        $content = $content.TrimEnd() + "`r`n$line`r`n"
    }
    [IO.File]::WriteAllText($envFile, $content)
}

function Invoke-Artisan([string[]]$arguments) {
    & $php (Join-Path $appDir 'artisan') @arguments
    if ($LASTEXITCODE -ne 0) { throw "php artisan $($arguments -join ' ') gagal." }
}

function Install-ClinicService([string]$name, [string]$exe, [string]$arguments, [string]$environment = '') {
    if (Get-Service $name -ErrorAction SilentlyContinue) { & $nssm remove $name confirm | Out-Null }
    & $nssm install $name $exe $arguments | Out-Null
    & $nssm set $name AppDirectory $appDir | Out-Null
    & $nssm set $name Start SERVICE_AUTO_START | Out-Null
    & $nssm set $name AppStdout (Join-Path $logDir "$name.log") | Out-Null
    & $nssm set $name AppStderr (Join-Path $logDir "$name.log") | Out-Null
    & $nssm set $name AppRotateFiles 1 | Out-Null
    & $nssm set $name AppRotateBytes 10485760 | Out-Null
    if ($environment) { & $nssm set $name AppEnvironmentExtra $environment | Out-Null }
}

function Get-LanAddress {
    $address = Get-NetIPAddress -AddressFamily IPv4 |
        Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.254.*' -and $_.PrefixOrigin -in 'Dhcp', 'Manual' } |
        Select-Object -First 1
    if ($address) { $address.IPAddress } else { 'localhost' }
}

if (-not $isUpdate -and -not $CloudUrl) {
    throw 'Pemasangan pertama butuh -CloudUrl (alamat ClinicOS cloud klinik).'
}
if (-not (Test-Path $AppZip)) { throw "Paket rilis $AppZip tidak ditemukan." }

$versions = Import-PowerShellDataFile (Join-Path $PSScriptRoot 'versions.psd1')
New-Item -ItemType Directory -Force -Path $runtime, $configDir, $logDir, $downloads | Out-Null
Start-Transcript -Path (Join-Path $logDir 'install.log') -Append | Out-Null

if ($isUpdate) {
    Write-Step 'Mencadangkan database sebelum pembaruan' 3
    $php = Join-Path $runtime 'Php\php.exe'
    Invoke-Artisan @('edge:backup')
    foreach ($service in $appServices) {
        if (Get-Service $service -ErrorAction SilentlyContinue) { Stop-Service $service -Force }
    }
}

# Caddy still gets IPv6 when another program holds port 80 on IPv4, so localhost works while tablets on the LAN IP hang.
$portOwners = Get-NetTCPConnection -LocalPort 80 -State Listen -ErrorAction SilentlyContinue |
    ForEach-Object { if ($_.OwningProcess -eq 4) { 'IIS atau layanan web Windows' } else { (Get-Process -Id $_.OwningProcess -ErrorAction SilentlyContinue).ProcessName } } |
    Where-Object { $_ -and $_ -ne 'caddy' } | Sort-Object -Unique
if ($portOwners) {
    throw "Port 80 sedang dipakai program lain ($($portOwners -join ', ')). Matikan program itu (misalnya IIS, XAMPP, atau Skype), lalu jalankan installer ini lagi."
}

Write-Step 'Memasang Microsoft Visual C++ Runtime (dibutuhkan PHP)' 8
$vcRedist = Start-Process (Get-PackageFile 'VcRedist') -ArgumentList '/install', '/quiet', '/norestart' -Wait -PassThru
# 1638: a newer runtime is already installed; 3010: installed, restart pending (PHP still runs).
if ($vcRedist.ExitCode -notin 0, 1638, 3010) { throw "Visual C++ Runtime gagal dipasang (kode $($vcRedist.ExitCode))." }

Write-Step 'Memasang PHP, Caddy, dan NSSM' 18
$phpDir = Get-Package 'Php'
$php = Join-Path $phpDir 'php.exe'
$phpCgi = Join-Path $phpDir 'php-cgi.exe'
$ini = Get-Content (Join-Path $phpDir 'php.ini-production') -Raw
foreach ($extension in 'bcmath', 'curl', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'sodium', 'zip', 'sockets', 'exif') {
    $ini = $ini -replace "(?m)^;extension=$extension\s*$", "extension=$extension"
}
$ini = $ini -replace '(?m)^;\s*extension_dir = "ext"', 'extension_dir = "ext"'
$ini = $ini -replace '(?m)^upload_max_filesize = .*$', 'upload_max_filesize = 8M'
$ini = $ini -replace '(?m)^post_max_size = .*$', 'post_max_size = 12M'
$ini = $ini -replace '(?m)^memory_limit = .*$', 'memory_limit = 512M'
$ini = $ini -replace '(?m)^;opcache.enable=.*$', 'opcache.enable=1'
$caBundle = Join-Path $phpDir 'cacert.pem'
Copy-Item (Get-PackageFile 'CaCert') $caBundle -Force
$ini += "`ncurl.cainfo = `"$caBundle`"`nopenssl.cafile = `"$caBundle`"`n"
[IO.File]::WriteAllText((Join-Path $phpDir 'php.ini'), $ini)
& $php -v | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'PHP tidak bisa dijalankan di PC ini (php -v gagal).' }
$caddy = Find-Exe (Get-Package 'Caddy') 'caddy.exe'
$nssm = Find-Exe (Get-Package 'Nssm') 'nssm.exe'

Write-Step 'Memasang aplikasi ClinicOS' 30
$staging = Join-Path $env:TEMP "clinicos-release-$(Get-Random)"
Expand-Archive -Path $AppZip -DestinationPath $staging
if ($isUpdate) {
    # .env and storage (photos, logs, sessions) belong to this PC; the release only brings code.
    Remove-Item (Join-Path $staging 'storage') -Recurse -Force -ErrorAction SilentlyContinue
    Copy-Item $envFile (Join-Path $staging '.env')
    $keep = Join-Path $InstallDir 'storage-keep'
    if (Test-Path $keep) { throw "$keep masih ada dari pembaruan yang gagal. Pindahkan isinya kembali ke $appDir\storage dulu." }
    Move-Item (Join-Path $appDir 'storage') $keep
}
robocopy $staging $appDir /MIR /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw "Gagal menyalin aplikasi (robocopy $LASTEXITCODE)." }
if ($isUpdate) { Move-Item $keep (Join-Path $appDir 'storage') }
Remove-Item $staging -Recurse -Force

if (-not $isUpdate) {
    Write-Step 'Membuat database lokal (MariaDB, hanya bisa diakses dari PC ini)' 45
    $mariaDir = Get-Package 'MariaDb'
    $dataDir = Join-Path $InstallDir 'data\mariadb'
    # mariadb-install-db creates only the last folder itself.
    New-Item -ItemType Directory -Force -Path (Split-Path $dataDir) | Out-Null
    $rootPassword = New-Secret
    $dbPassword = New-Secret
    & (Find-Exe $mariaDir 'mariadb-install-db.exe') "--datadir=$dataDir" "--password=$rootPassword" '--service=ClinicOS-DB' '--port=3306'
    if ($LASTEXITCODE -ne 0) { throw 'mariadb-install-db gagal.' }
    Add-Content (Join-Path $dataDir 'my.ini') "`r`n[mysqld]`r`nbind-address=127.0.0.1`r`ncharacter-set-server=utf8mb4`r`ncollation-server=utf8mb4_unicode_ci`r`n"
    Set-Service ClinicOS-DB -StartupType Automatic
    Start-Service ClinicOS-DB
    $sql = "CREATE DATABASE clinicos_edge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'clinicos_edge'@'localhost' IDENTIFIED BY '$dbPassword'; GRANT ALL ON clinicos_edge.* TO 'clinicos_edge'@'localhost'; FLUSH PRIVILEGES;"
    & (Find-Exe $mariaDir 'mariadb.exe') -uroot "-p$rootPassword" -e $sql
    if ($LASTEXITCODE -ne 0) { throw 'Membuat database gagal.' }
    $rootFile = Join-Path $configDir 'mariadb-root.txt'
    Set-Content $rootFile $rootPassword
    icacls $rootFile /inheritance:r /grant:r 'Administrators:F' 'SYSTEM:F' | Out-Null

    Write-Step 'Menyiapkan konfigurasi aplikasi' 55
    Copy-Item (Join-Path $appDir '.env.edge.example') $envFile
    $lan = Get-LanAddress
    Set-EnvValue 'APP_URL' "http://$lan"
    Set-EnvValue 'DB_PASSWORD' $dbPassword
    # Browser reaches Reverb through Caddy on the page's own address, so a changed LAN IP needs no new setting.
    Set-EnvValue 'REVERB_APP_KEY' 'clinicos-edge'
    Set-EnvValue 'REVERB_APP_SECRET' (New-Secret)
    Set-EnvValue 'REVERB_HOST' '127.0.0.1'
    Set-EnvValue 'REVERB_PORT' '8080'
    Set-EnvValue 'REVERB_SERVER_HOST' '127.0.0.1'
    Set-EnvValue 'REVERB_ALLOWED_ORIGINS' '*'
    Set-EnvValue 'EDGE_MYSQLDUMP' (Find-Exe $mariaDir 'mariadb-dump.exe')
    Set-EnvValue 'EDGE_CLOUD_URL' $CloudUrl.TrimEnd('/')
    # key:generate only replaces an existing APP_KEY line.
    Set-EnvValue 'APP_KEY' ''
    Invoke-Artisan @('key:generate', '--force')
}

Write-Step 'Memperbarui struktur database' 62
Invoke-Artisan @('migrate', '--force')
# Roles and permissions are matched by name when staff arrive from the cloud, so they must exist locally first.
Invoke-Artisan @('db:seed', '--class=RoleAndPermissionSeeder', '--force')
if (-not (Test-Path (Join-Path $appDir 'public\storage'))) { Invoke-Artisan @('storage:link') }

if (-not $isUpdate -and $ActivationCode) {
    Write-Step 'Menghubungkan PC ini ke cloud' 75
    Invoke-Artisan @('edge:activate', $ActivationCode, "--cloud=$CloudUrl", "--name=$env:COMPUTERNAME")
}

Write-Step 'Mendaftarkan layanan Windows' 82
$upstreams = (0..($PhpWorkers - 1) | ForEach-Object { "127.0.0.1:$(9000 + $_)" }) -join ' '
$public = (Join-Path $appDir 'public') -replace '\\', '/'
@"
{
    admin off
}

:80 {
    root * $public
    encode gzip
    @reverb path /app/*
    reverse_proxy @reverb 127.0.0.1:8080
    php_fastcgi $upstreams
    file_server
}
"@ | Set-Content (Join-Path $configDir 'Caddyfile') -Encoding ASCII

# shortcut: php-cgi serves one request at a time per process, so a few processes share the load; enough for a branch's handful of staff.
foreach ($worker in 0..($PhpWorkers - 1)) {
    Install-ClinicService "ClinicOS-PHP-$worker" $phpCgi "-b 127.0.0.1:$(9000 + $worker)" 'PHP_FCGI_MAX_REQUESTS=500'
}
Install-ClinicService 'ClinicOS-Web' $caddy "run --config `"$(Join-Path $configDir 'Caddyfile')`" --adapter caddyfile"
Install-ClinicService 'ClinicOS-Queue' $php 'artisan queue:work --sleep=3 --tries=3 --max-time=3600'
Install-ClinicService 'ClinicOS-Scheduler' $php 'artisan schedule:work'
Install-ClinicService 'ClinicOS-Reverb' $php 'artisan reverb:start --host=127.0.0.1 --port=8080'
foreach ($service in $appServices) { Start-Service $service }

Write-Step 'Menyelesaikan pengaturan PC' 94
if (-not (Get-NetFirewallRule -DisplayName 'ClinicOS Web' -ErrorAction SilentlyContinue)) {
    New-NetFirewallRule -DisplayName 'ClinicOS Web' -Direction Inbound -Protocol TCP -LocalPort 80 -Action Allow -Profile Private, Domain | Out-Null
}

# Signed requests are refused when the PC clock drifts too far from the cloud.
Set-Service w32time -StartupType Automatic
Start-Service w32time -ErrorAction SilentlyContinue
w32tm /resync /force | Out-Null

$bitlocker = Get-BitLockerVolume -MountPoint $env:SystemDrive -ErrorAction SilentlyContinue
if (-not $bitlocker -or $bitlocker.ProtectionStatus -ne 'On') {
    Write-Warning "BitLocker belum aktif di $env:SystemDrive. PC ini menyimpan data medis; aktifkan BitLocker agar data aman bila PC hilang."
}

if ($NameClinicos -and $env:COMPUTERNAME -ne 'CLINICOS') {
    Rename-Computer -NewName 'CLINICOS' -Force
    Write-Warning 'Nama PC diganti menjadi CLINICOS. Restart PC ini agar komputer lain bisa membuka http://clinicos.'
}

$lan = Get-LanAddress
Write-Host "`nSelesai. Buka ClinicOS di tablet atau komputer lain lewat: http://$lan" -ForegroundColor Green
Write-Host "Status PC cabang: http://$lan/edge/sync"
if (-not $isUpdate -and -not $ActivationCode) {
    Write-Host 'Langkah terakhir: masuk dengan akun admin klinik di browser yang terbuka, lalu pilih cabang PC ini.' -ForegroundColor Yellow
    Start-Process 'http://localhost/edge/connect'
}
