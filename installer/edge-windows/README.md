# Installer PC cabang (Edge Node) Windows

Dokumen terkait: [panduan staf](PANDUAN-STAF.md) (cetak satu halaman untuk meja depan) dan [checklist uji lapangan](UJI-LAPANGAN.md).

PC cabang menjalankan ClinicOS beserta database lokal, jadi cabang tetap bisa melayani pasien saat internet mati. Staf membuka ClinicOS lewat alamat PC ini di jaringan klinik, dan data dikirim ke cloud setiap menit.

## Sebelum mulai (sekali, oleh pengelola rilis)

1. Isi `Url` dan `Sha256` di `versions.psd1` untuk PHP (versi sama dengan cloud), MariaDB, Caddy, dan NSSM. Installer menolak berjalan kalau ada yang kosong atau hash-nya tidak cocok.
2. Buat paket rilis dari commit yang akan dipasang:

   ```powershell
   .\installer\edge-windows\make-release.ps1 -Output C:\rilis\clinicos-edge.zip
   ```

## Pasang di PC cabang

Syarat: Windows 10/11 64-bit, RAM minimal 8 GB, port 80 belum dipakai (matikan IIS/Skype bila ada), dan internet aktif saat pemasangan.

1. Di cloud, buka **Profil klinik → Cabang**, lalu klik **Buat kode pasang PC** pada cabang yang dituju. Kodenya berlaku 24 jam dan hanya bisa dipakai sekali.
2. Salin folder `installer\edge-windows` dan paket rilis ke PC cabang.
3. Buka PowerShell **sebagai Administrator**, lalu jalankan:

   ```powershell
   Set-ExecutionPolicy -Scope Process Bypass
   .\install.ps1 -AppZip .\clinicos-edge.zip -CloudUrl https://alamat-cloud -ActivationCode ABCD-2345
   ```

4. Setelah selesai, installer menampilkan alamat seperti `http://192.168.1.10`. Buka alamat itu di tablet dan komputer lain di klinik. Salinan data pertama dari cloud butuh beberapa menit, dan progresnya terlihat di halaman login.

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

Untuk mencabut PC yang hilang atau diganti, buka cloud **Cabang → Cabut PC**. Setelah dicabut, PC itu tidak bisa lagi mengirim atau menarik data.
