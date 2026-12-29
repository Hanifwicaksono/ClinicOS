---
title: "Booking dan antrean"
description: "Walk-in, check-in, memanggil pasien, dan layar TV antrean."
sidebar:
  order: 2
---

## Pasien datang langsung (walk-in)

1. Buka menu **Antrean hari ini**, lalu klik **+ Booking walk-in**. Untuk booking hari lain, buka menu **Booking & antrean**, lalu klik **+ Booking baru**.
2. Pilih **Pasien terdaftar**, lalu ketik minimal 2 huruf nama pasien untuk mencarinya. Bila tidak ditemukan, pilih **Pasien baru** dan isi datanya.
3. Di bagian **Jadwal & layanan**, pilih layanan, dokter, dan sesi praktik.
4. Isi **Catatan** bila perlu, lalu klik **Buat booking**.
5. Pasien mendapat **nomor antrean**. Beri tahu nomornya ke pasien.

Pasien yang booking online sendiri langsung muncul di antrean; tidak perlu didaftarkan ulang.

## Mengelola antrean hari ini

Buka menu **Antrean hari ini**. Saring per **Cabang**, **Dokter**, **Sesi**, atau **Status** bila perlu, lalu klik **Terapkan filter**.

Di setiap kartu pasien ada tombol sesuai statusnya:

| Tombol | Kapan dipakai |
| --- | --- |
| **Check-in** | Pasien sudah datang di klinik |
| **Panggil** | Giliran pasien masuk ruang periksa |
| **Mulai periksa** | Pasien sudah di ruang periksa |
| **Lewati** | Pasien dipanggil tetapi belum ada; giliran pindah ke pasien berikutnya |
| **Kembalikan** | Pasien yang dilewati sudah datang lagi |
| **Tidak hadir** | Pasien tidak datang sampai sesi berakhir |
| **Batalkan** | Booking dibatalkan |

Panggil pasien **satu per satu dalam setiap sesi dokter**, sesuai urutan kedatangan.

## Layar TV antrean

Buka alamat berikut di browser TV atau komputer di ruang tunggu, lalu buat layar penuh (tekan **F11**):

`https://clinicos.my.id/display/<slug-klinik>`

Ganti `<slug-klinik>` dengan slug klinik Anda, misalnya `klinik-sehat`. Layar diperbarui sendiri saat pasien dipanggil.

Pasien juga bisa memantau antrean dari HP lewat `https://<slug-klinik>.clinicos.my.id/queue`.

## Membatalkan booking

1. Buka booking dari menu **Booking & antrean**.
2. Klik **Batalkan booking**, isi **Alasan pembatalan (opsional)**, lalu klik **Konfirmasi pembatalan**.

Untuk memindahkan jadwal atau dokter, klik **Pindahkan jadwal / dokter** di halaman yang sama. Lihat [Ganti jadwal dan dokter berhalangan](/resepsionis/ganti-jadwal/).

## Masalah umum

| Gejala | Cara mengatasi |
| --- | --- |
| Antrean tidak bergerak sendiri | Muat ulang halaman. Bila sering terjadi, lihat [Antrean tidak bergerak sendiri](/troubleshooting/realtime/) |
| Dokter atau sesi tidak bisa dipilih | Jadwal dokter belum dibuat atau kuota penuh. Lihat [Dokter dan jadwal praktik](/owner/dokter-dan-jadwal/) |
| Muncul kotak **Buka PC cabang** | Cabang ini memakai PC cabang. Klik tombolnya; antrean cabang hanya bisa diubah di sana |
