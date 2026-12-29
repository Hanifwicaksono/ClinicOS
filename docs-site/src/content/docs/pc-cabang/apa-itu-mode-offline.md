---
title: "Apa itu mode offline"
description: "Cara kerja PC cabang, dan apa yang tetap jalan saat internet mati."
sidebar:
  order: 1
---

ClinicOS biasanya berjalan di internet (cloud). Kalau internet klinik mati, pelayanan ikut berhenti. **Mode offline** mencegah itu dengan satu PC Windows di cabang, yang disebut **PC cabang**.

## Cara kerjanya

1. ClinicOS dipasang di satu PC Windows di cabang. PC ini menyimpan salinan data klinik.
2. Staf cabang (resepsionis, dokter, kasir) **selalu** membuka ClinicOS lewat PC cabang, dari komputer atau tablet yang tersambung ke WiFi klinik.
3. Setiap menit, PC cabang mengirim data baru ke cloud dan mengambil perubahan dari cloud.
4. Saat internet mati, staf tetap bekerja seperti biasa. Data yang tertunda dikirim otomatis begitu internet kembali.

Karena staf selalu memakai PC cabang, **tidak ada yang perlu diganti saat internet mati**. Owner dan pasien tetap memakai ClinicOS lewat internet seperti biasa.

## Yang tetap jalan saat internet mati

| Bagian | Saat internet mati |
| --- | --- |
| Pendaftaran pasien, booking walk-in, check-in, antrean | Tetap jalan |
| Pemeriksaan, rekam medis, resep | Tetap jalan |
| Tagihan dan pembayaran tunai di kasir | Tetap jalan |
| Booking online oleh pasien | Berhenti sampai internet kembali |
| Pembayaran langganan ClinicOS dan tutup kas | Dilakukan lewat cloud saat online |

## Yang dibutuhkan

- Satu PC atau laptop **Windows 10 atau 11 (64-bit)** yang menyala selama jam praktik. PC resepsionis juga bisa.
- WiFi atau jaringan kabel di klinik. **Router harus tetap menyala** walau internet mati, karena tablet dan komputer lain tersambung ke PC cabang lewat jaringan ini.
- Port 80 di PC itu tidak dipakai program lain (misalnya XAMPP atau IIS).
- Satu PC cabang untuk setiap cabang.

## Selanjutnya

[Memasang PC cabang](/pc-cabang/memasang/)
