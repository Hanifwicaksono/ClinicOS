---
title: "Lampu status dan sinkronisasi"
description: "Arti lampu hijau, kuning, dan merah, serta halaman Sinkronisasi Edge."
sidebar:
  order: 4
---

Ada dua tempat untuk melihat kondisi PC cabang.

## Dari cloud: menu Mode offline

Owner dan admin bisa memantau semua cabang dari mana saja. Setiap cabang punya satu kartu:

| Status | Artinya |
| --- | --- |
| **Belum ada PC cabang** | Cabang memakai cloud saja; tanpa internet, pelayanan berhenti |
| **Menunggu PC terhubung** | PC sudah terdaftar, tetapi belum mengirim laporan pertama |
| **Menyalin data N%** | Data klinik sedang disalin ke PC. Biarkan PC menyala |
| **Siap** | Cabang tetap bisa melayani pasien saat internet mati |
| **Perlu perhatian** | Ada masalah; alasannya tertulis di kartu |
| **Tidak sinkron sejak …** | PC mati, internet cabang putus, atau layanan ClinicOS di PC berhenti. Pelayanan di cabang tetap bisa berjalan bila PC menyala |

## Dari PC cabang: halaman Sinkronisasi Edge

Di PC cabang, buka halaman **Sinkronisasi Edge** (alamat `/edge/sync`). Lampunya:

| Lampu | Artinya | Yang perlu dilakukan |
| --- | --- | --- |
| 🟢 **Semua baik** | Data tersinkron | Tidak ada |
| 🟡 **Berjalan, ada yang perlu diperhatikan** | Pelayanan tetap jalan, ada hal kecil | Baca alasannya di halaman |
| 🔴 **Perlu teknisi** | Ada masalah yang bisa mengganggu data | Lihat [PC cabang tidak sinkron](/troubleshooting/pc-tidak-sinkron/) |

Alasan yang sering muncul:

- **Internet terputus.** Pelayanan tetap berjalan; data dikirim otomatis saat tersambung.
- **Data cabang masih disalin dari cloud (N%).** Tunggu sampai 100%.
- **N data belum terkirim lebih dari … menit.** Biasanya karena internet lambat atau mati.
- **N data perlu dicek di bawah.** Ada data yang berbenturan dengan perubahan di cloud; buka bagian **Perlu diselesaikan**.
- **Sisa disk PC tinggal N%.** Hapus berkas lain dari PC.
- **Belum ada cadangan database dalam 36 jam terakhir.** Cadangan otomatis berjalan setiap malam pukul 21.30; pastikan PC menyala pada jam itu.

Tombol **Sinkronkan sekarang** mengirim data tanpa menunggu putaran berikutnya.
