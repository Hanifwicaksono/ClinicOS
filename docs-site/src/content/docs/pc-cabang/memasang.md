---
title: "Memasang PC cabang"
description: "Mengunduh installer, melewati peringatan Windows, dan menghubungkan PC ke klinik."
sidebar:
  order: 2
---

Pemasangan biasanya selesai dalam 15–30 menit dan bisa dilakukan owner sendiri, tanpa teknisi.

:::note[Sebelum mulai]
Siapkan email dan password **akun owner atau admin klinik**. Pastikan PC tersambung ke internet selama pemasangan.
:::

## 1. Unduh installer

1. Di PC yang akan dijadikan PC cabang, buka ClinicOS di browser dan masuk sebagai owner atau admin.
2. Buka menu **Mode offline**.
3. Klik **Unduh installer**. File `ClinicOS-Cabang-Setup.exe` (sekitar 180 MB) tersimpan di folder Downloads.

## 2. Jalankan installer

1. Klik dua kali `ClinicOS-Cabang-Setup.exe`.
2. Windows mungkin menampilkan layar biru **"Windows protected your PC"**. Ini wajar untuk installer baru. Klik **More info**, lalu **Run anyway**.
3. Bila Windows bertanya "Do you want to allow this app to make changes", klik **Yes**.
4. Ikuti layar installer: **Lanjut**, lalu **Pasang**.
   - Centang **Ganti nama PC menjadi CLINICOS** bila ingin komputer lain bisa membuka ClinicOS dengan alamat `http://clinicos`.
5. Tunggu sampai progress bar penuh, biasanya 5–15 menit. **Jangan matikan PC.**
6. Klik **Selesai**. Browser terbuka di halaman **Hubungkan PC ini**.

:::caution
Bila installer menampilkan **"Pemasangan belum berhasil"**, baca alasannya di layar, lalu lihat [Installer PC cabang gagal](/troubleshooting/installer-gagal/). Menjalankan installer lagi aman.
:::

## 3. Hubungkan PC ke cabang

1. Di halaman **Hubungkan PC ini**, masuk dengan email dan password akun owner atau admin klinik, lalu klik **Lanjut**.
2. Pilih cabang tempat PC ini berada, lalu klik **Hubungkan**.
   - Bila cabang itu sudah punya PC cabang, centang **Ganti PC lama di cabang itu**. Data yang belum terkirim dari PC lama akan hilang.
3. PC mulai menyalin data klinik. Biarkan PC menyala sampai salinan mencapai 100%.

Password Anda tidak disimpan di PC cabang.

:::tip[Masuk dengan Google?]
Akun yang masuk dengan Google tidak punya password. Di cloud, buka **Mode offline → Cara lain: kode pasang PC → Buat kode pasang PC**, lalu minta teknisi memakai kode itu.
:::

## 4. Cek hasilnya

Di cloud, buka menu **Mode offline**. Kartu cabang berubah dari **Menunggu PC terhubung**, ke **Menyalin data**, lalu **Siap**.

## Selanjutnya

[Tablet dan komputer lain](/pc-cabang/tablet-dan-komputer/)
