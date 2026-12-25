# Paket pihak ketiga yang ikut di installer PC cabang. Hash dikunci di sini oleh pengelola rilis;
# make-release.ps1 dan install.ps1 menolak file yang hash-nya tidak cocok.
#   PHP     : https://windows.php.net/download/  (Non Thread Safe, x64, zip; sama minor-nya dengan PHP di cloud)
#   MariaDB : https://mariadb.org/download/      (Windows x86_64, ZIP file, rilis LTS)
#   Caddy   : https://github.com/caddyserver/caddy/releases  (caddy_*_windows_amd64.zip)
#   NSSM    : https://nssm.cc/download            (nssm-2.24.zip, pakai win64\nssm.exe)
# shortcut: windows.php.net moves a superseded build to /downloads/releases/archives/; bump PHP here when the Url stops working.
@{
    # Hash dari https://windows.php.net/downloads/releases/releases.json (Des 2026).
    Php     = @{ Url = 'https://windows.php.net/downloads/releases/php-8.5.14-nts-Win32-vs17-x64.zip'; Sha256 = '4cebe0d74f4945e2713062466d5d7cd32c50868ea38bc5606fe95360d582d8ae' }
    # Hash dari https://downloads.mariadb.org/rest-api/mariadb/12.3/latest/ (12.3 LTS, Des 2026).
    MariaDb = @{ Url = 'https://downloads.mariadb.org/rest-api/mariadb/12.3.4/mariadb-12.3.4-winx64.zip'; Sha256 = '178020ae8ff7d0caf77b5a3ad7e33e574e13001352d31b02503f97224e4b1f77' }
    # Hash dari digest aset rilis GitHub caddyserver/caddy v2.11.9.
    Caddy   = @{ Url = 'https://github.com/caddyserver/caddy/releases/download/v2.11.9/caddy_2.11.9_windows_amd64.zip'; Sha256 = 'ad93112d335ee687100c4c9f11bced16ca590377976b7fe7883882b9e797e472' }
    # NSSM tidak menerbitkan hash: dihitung dari unduhan nssm.cc (25 Des 2026, 351.793 byte, isi bertanggal 31 Agu 2014).
    # shortcut: nssm.cc often answers 503 for a while; make-release.ps1 simply fails then, retry later.
    Nssm    = @{ Url = 'https://nssm.cc/release/nssm-2.24.zip'; Sha256 = '727d1e42275c605e0f04aba98095c38a8e1e46def453cdffce42869428aa6743' }
}
