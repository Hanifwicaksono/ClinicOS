---
title: "Installer PC cabang gagal"
description: "Setiap pesan gagal installer, cara mengatasinya, dan letak catatan pemasangan."
sidebar:
  order: 3
---

Bila pemasangan gagal, installer menampilkan **"Pemasangan belum berhasil"** beserta alasannya. Menjalankan installer lagi **aman**: data yang sudah ada tidak terhapus.

## Pesan dan cara mengatasinya

| Pesan di layar | Cara mengatasi |
| --- | --- |
| **Port 80 sedang dipakai program lain (…)** | Tutup program yang disebut. Untuk XAMPP, hentikan Apache di XAMPP Control Panel. Untuk IIS, matikan lewat **Turn Windows features on or off**. Lalu jalankan installer lagi |
| **Visual C++ Runtime gagal dipasang** | Jalankan Windows Update sampai selesai, restart PC, lalu jalankan installer lagi |
| **PHP tidak bisa dijalankan di PC ini** | Pastikan Windows 64-bit dan sudah diperbarui, lalu jalankan installer lagi |
| **Hash … tidak cocok** atau **Paket rilis … tidak ditemukan** | File installer rusak. Unduh ulang installer dari menu **Mode offline** |
| **Gagal menyalin aplikasi** | Tutup semua jendela folder `C:\ClinicOS`, cek sisa disk, lalu jalankan installer lagi |
| **… masih ada dari pembaruan yang gagal** | Hubungi dukungan sebelum menjalankan installer lagi, supaya foto dan berkas pasien tidak tertimpa |
| **mariadb-install-db gagal** atau **Membuat database gagal** | Restart PC, lalu jalankan installer lagi. Bila tetap gagal, hubungi dukungan |
| **Penyebabnya belum diketahui** | Hubungi dukungan dan kirim catatan pemasangan (lihat di bawah) |

## Peringatan yang bukan kegagalan

- **"Windows protected your PC"** (layar biru): klik **More info → Run anyway**. Installer ClinicOS belum bertanda tangan digital.
- **BitLocker belum aktif:** pemasangan tetap berhasil. Sebaiknya aktifkan BitLocker agar data pasien aman bila PC hilang.

## Setelah selesai, halaman tidak terbuka

| Gejala | Cara mengatasi |
| --- | --- |
| **Tidak bisa menghubungi cloud** di halaman Hubungkan PC ini | Cek internet PC. Buka situs lain di browser yang sama; bila bisa, tunggu satu menit lalu coba lagi |
| Tablet tidak bisa membuka PC cabang, padahal di PC sendiri bisa | Lihat [Tablet tidak bisa membuka PC cabang](/troubleshooting/tablet/) |

## Catatan pemasangan

Catatan lengkap ada di `C:\ClinicOS\logs\install.log`. Kirim file ini bersama foto layar pesan gagal ke [dukungan](/troubleshooting/hubungi-dukungan/).
