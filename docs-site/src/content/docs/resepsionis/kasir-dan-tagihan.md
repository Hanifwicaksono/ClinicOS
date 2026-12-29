---
title: "Kasir dan tagihan"
description: "Membuat tagihan, mencatat pembayaran, refund, dan mencetak dokumen."
sidebar:
  order: 4
---

## Alur tagihan

1. Setelah dokter selesai memeriksa dan memvalidasi layanan yang diberikan, tagihan menjadi **final**.
2. Resepsionis atau kasir mencatat pembayaran pasien.
3. Setelah dana diverifikasi, bukti pembayaran bisa dicetak.

Semua tagihan ada di menu **Tagihan pasien**. Saring dengan **Draft**, **Belum lunas**, atau **Lunas atau selesai**, lalu klik **Lihat rincian**.

## Mencatat pembayaran

1. Buka tagihan, lalu ke bagian **Catat penerimaan**.
2. Pilih **Jenis**: **Pembayaran tagihan final**.
3. Isi **Nominal (Rp)** dan pilih **Metode**:
   - **Tunai**: catat hanya setelah uang benar-benar diterima dan dihitung;
   - **QRIS** atau **Transfer**: tercatat **pending** dulu, lalu diverifikasi setelah dana benar-benar masuk. Bukti kirim dari pasien saja belum melunasi tagihan.
4. Simpan. Untuk QRIS atau transfer, verifikasi transaksinya setelah dana terlihat di rekening.

## Uang muka

Bila layanan mengizinkan uang muka, buka tagihan dari halaman booking dengan tombol **Buka tagihan**, lalu catat dengan jenis **Uang muka layanan yang diizinkan**. Uang muka dialokasikan otomatis saat tagihan final.

## Mencetak bukti pembayaran

Di bagian **Bukti penerimaan dan pernyataan terpisah**, centang **Identitas penerima telah diverifikasi sebelum penyerahan**, lalu klik **Cetak bukti ini**. Bukti pembayaran baru terbit setelah dana diverifikasi.

## Diskon, refund, dan koreksi

Di bagian **Penyesuaian tagihan dan pengembalian dana**, pilih **Jenis pengajuan**, misalnya **Diskon** atau **Refund kelebihan/dana belum dialokasikan**, isi alasannya, lalu klik **Ajukan untuk persetujuan**.

- Pengajuan harus disetujui **orang lain**: pengaju dan penyetuju tidak boleh sama.
- Untuk refund, catat uang keluar **setelah** uang benar-benar dikembalikan ke pasien.
- Koreksi biaya layanan mengikuti validasi dokter.

## Saat internet mati

Bila cabang memakai [PC cabang](/pc-cabang/apa-itu-mode-offline/), pembayaran tetap bisa dicatat saat internet mati. [Tutup kas](/resepsionis/tutup-kas/) dilakukan lewat cloud setelah internet kembali.
