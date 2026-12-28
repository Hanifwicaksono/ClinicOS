# Installer PC cabang (Edge Node) Windows

Dokumen terkait: [panduan staf](PANDUAN-STAF.md) (cetak satu halaman untuk meja depan) dan [checklist uji lapangan](UJI-LAPANGAN.md).

PC cabang menjalankan ClinicOS beserta database lokal, jadi cabang tetap bisa melayani pasien saat internet mati. Staf membuka ClinicOS lewat alamat PC ini di jaringan klinik, dan data dikirim ke cloud setiap menit.

## Membuat installer (oleh pengelola rilis)

Sekali di mesin pembuat rilis: pasang git, composer, npm, dan [Inno Setup 6](https://jrsoftware.org/isdl.php). Versi dan hash semua paket sudah dikunci di `versions.psd1`.

1. Commit perubahan, lalu dari root repo jalankan:

   ```powershell
   .\installer\edge-windows\make-release.ps1 -Output C:\rilis\clinicos-edge.zip -Installer -CloudUrl https://clinicos.my.id
   ```

   Hasilnya `C:\rilis\ClinicOS-Cabang-Setup.exe`: satu file berisi aplikasi, PHP, MariaDB, Caddy, dan NSSM. Alamat cloud tertanam di dalamnya, jadi owner tidak perlu mengetik apa pun. Untuk server testing, pakai `-CloudUrl https://testing.clinicos.my.id`.
2. Unggah ke GitHub Releases (repo publik, tanpa beban VPS):

   ```powershell
   gh release create cabang-$(git rev-parse --short HEAD) C:\rilis\ClinicOS-Cabang-Setup.exe --title "PC cabang $(git rev-parse --short HEAD)" --latest
   ```

3. Isi `EDGE_INSTALLER_URL` di `.env` cloud sekali saja dengan `https://github.com/Hanifwicaksono/ClinicOS/releases/latest/download/ClinicOS-Cabang-Setup.exe`. Tombol **Unduh installer** di halaman Mode offline selalu memberi rilis terbaru. Installer untuk testing diunggah sebagai `--prerelease` (tidak dianggap "latest"), dan `.env` staging menunjuk ke tag itu.

Lisensi paket yang ikut: PHP License, MariaDB GPLv2 (source: https://mariadb.org/download/), Caddy Apache-2.0, NSSM public domain. Berkas lisensi masing-masing ikut terpasang di `C:\ClinicOS\runtime`.

## Pasang di PC cabang (oleh owner)

1. Di PC Windows cabang, buka cloud → **Mode offline** → **Unduh installer**.
2. Jalankan `ClinicOS-Cabang-Setup.exe`. Windows menampilkan layar biru "Windows protected your PC" karena installer belum bertanda tangan: klik **More info → Run anyway**, lalu **Yes** saat diminta izin administrator.
3. Ikuti layar installer (5–15 menit). Progress bar menunjukkan langkah yang sedang berjalan; PC jangan dimatikan.
4. Browser membuka **Hubungkan PC ini**: masuk dengan akun admin klinik, lalu pilih cabang.

Menjalankan installer versi baru di PC yang sama = memperbarui; database dicadangkan dulu. Kalau gagal, catatannya ada di `C:\ClinicOS\logs\install.log`.

## Pasang dengan skrip (teknisi)

Syarat: Windows 10/11 64-bit, RAM minimal 8 GB, port 80 belum dipakai (matikan IIS/Skype bila ada), dan internet aktif saat pemasangan.

1. Salin folder `installer\edge-windows` dan paket rilis ke PC cabang.
2. Buka PowerShell **sebagai Administrator**, lalu jalankan:

   ```powershell
   Set-ExecutionPolicy -Scope Process Bypass
   .\install.ps1 -AppZip .\clinicos-edge.zip -CloudUrl https://alamat-cloud
   ```

3. Di akhir pemasangan, browser membuka halaman **Hubungkan PC ini**. Owner atau admin klinik masuk dengan email dan password akun cloud, lalu memilih cabang PC ini. Password tidak disimpan di PC. Kalau cabang itu sudah punya PC, centang **Ganti PC lama**.
4. Installer menampilkan alamat seperti `http://192.168.1.10`. Status cabang di halaman **Mode offline** di cloud berubah menjadi "Menyalin data" lalu "Siap". Buka alamat itu di tablet dan komputer lain di klinik. Salinan data pertama dari cloud butuh beberapa menit, dan progresnya terlihat di halaman login.

**Owner masuk dengan Google, atau pemasangan oleh teknisi tanpa owner di tempat:** di cloud buka **Mode offline → Cara lain: kode pasang PC → Buat kode pasang PC** (berlaku 24 jam, sekali pakai), lalu tambahkan `-ActivationCode ABCD-2345` pada perintah di langkah 2. Langkah 3 tidak muncul.

**Tablet dan komputer lain di klinik:**

- Staf yang membuka alamat cloud dari WiFi cabang melihat tombol **Buka PC cabang** setelah login. Begitu terbuka di PC cabang, petunjuk **Tambahkan ke layar utama** muncul; ikon itu selalu membuka PC cabang, juga saat internet mati.
- Untuk komputer Windows, tambahkan `-NameClinicos` pada perintah pemasangan: nama PC menjadi `CLINICOS` (perlu restart), lalu komputer lain cukup membuka `http://clinicos`. Tablet sering tidak bisa memakai nama ini; pakai ikon di layar utama.

Saran:

- Atur IP tetap untuk PC ini di router (DHCP reservation), supaya alamatnya tidak berubah.
- Aktifkan BitLocker, karena PC ini menyimpan data medis. Installer memberi peringatan kalau BitLocker belum aktif.

## Memperbarui

Buat paket rilis baru, lalu jalankan ulang tanpa kode aktivasi:

```powershell
.\install.ps1 -AppZip .\clinicos-edge-baru.zip
```

Installer mencadangkan database dulu, mempertahankan `.env` dan `storage` (termasuk foto RME), lalu menjalankan migrasi. Kalau versi PC cabang tertinggal dari cloud, sinkron berhenti dengan pesan "PC cabang perlu diperbarui". Data tetap tersimpan di PC sampai pembaruan dipasang.

## Yang dipasang

| Bagian | Lokasi / layanan |
| --- | --- |
| Aplikasi | `C:\ClinicOS\app` |
| Database MariaDB (hanya dari PC ini) | layanan `ClinicOS-DB`, data di `C:\ClinicOS\data\mariadb`, password root di `C:\ClinicOS\config\mariadb-root.txt` (hanya Administrator) |
| Web server Caddy (port 80) | layanan `ClinicOS-Web` |
| PHP | layanan `ClinicOS-PHP-0` s.d. `ClinicOS-PHP-3` |
| Antrean kerja, jadwal (sinkron tiap menit, cadangan 21:30), realtime | `ClinicOS-Queue`, `ClinicOS-Scheduler`, `ClinicOS-Reverb` |
| Cadangan harian (7 terakhir) | `C:\ClinicOS\app\storage\app\edge-backups` |
| Log layanan | `C:\ClinicOS\logs` |

Kondisi PC terlihat di halaman **Sinkronisasi Edge** (`/edge/sync`), dengan lampu hijau, kuning, atau merah.

Untuk mencabut PC yang hilang atau diganti, buka cloud **Mode offline → Cabut PC**. Setelah dicabut, PC itu tidak bisa lagi mengirim atau menarik data.
