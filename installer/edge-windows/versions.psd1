# Paket pihak ketiga yang dipasang install.ps1. Isi Url dan Sha256 saat menetapkan versi rilis PC cabang;
# installer menolak berjalan bila salah satunya kosong atau hash unduhan tidak cocok.
#   PHP     : https://windows.php.net/download/  (Non Thread Safe, x64, zip; sama dengan versi PHP di cloud)
#   MariaDB : https://mariadb.org/download/      (Windows x86_64, ZIP file, rilis LTS)
#   Caddy   : https://github.com/caddyserver/caddy/releases  (caddy_*_windows_amd64.zip)
#   NSSM    : https://nssm.cc/download            (nssm-2.24.zip, pakai win64\nssm.exe)
@{
    Php     = @{ Url = ''; Sha256 = '' }
    MariaDb = @{ Url = ''; Sha256 = '' }
    Caddy   = @{ Url = ''; Sha256 = '' }
    Nssm    = @{ Url = ''; Sha256 = '' }
}
