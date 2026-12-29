---
title: "PC cabang tidak sinkron"
description: "Lampu kuning atau merah, PC belum sinkron, dan jam PC yang salah."
sidebar:
  order: 4
---

Selama PC cabang menyala, **pelayanan di cabang tetap berjalan** walau sinkron bermasalah. Data yang tertunda dikirim otomatis setelah masalahnya beres.

Buka halaman **Sinkronisasi Edge** di PC cabang untuk melihat alasannya. Arti lampunya ada di [Lampu status dan sinkronisasi](/pc-cabang/lampu-status/).

## Masalah dan cara mengatasinya

| Gejala atau pesan | Cara mengatasi |
| --- | --- |
| Di cloud: **Tidak sinkron sejak …** | Pastikan PC cabang menyala dan tersambung ke internet. Restart PC bila perlu; ClinicOS berjalan sendiri setelah PC menyala |
| **Internet terputus.** | Tunggu internet kembali. Tidak ada yang perlu dilakukan |
| **N data belum terkirim lebih dari … menit.** | Cek internet cabang, lalu klik **Sinkronkan sekarang** |
| **N data perlu dicek di bawah.** | Buka bagian **Perlu diselesaikan** di halaman Sinkronisasi Edge dan tinjau datanya |
| **PC cabang perlu diperbarui: versinya tidak cocok dengan cloud.** | Unduh installer terbaru dari menu **Mode offline** dan jalankan di PC cabang. Data di PC cabang tetap aman |
| **Edge Node tidak dikenali atau tanda tangan tidak valid.** | Pastikan **jam dan tanggal PC benar** (Settings → Time & language → aktifkan *Set time automatically*). Bila PC sudah dicabut atau diganti di cloud, hubungkan ulang dengan menjalankan installer |
| **Disk PC hampir penuh** atau **Sisa disk PC tinggal N%** | Hapus berkas lain dari PC, atau kosongkan Recycle Bin |
| **Cadangan malam gagal** atau **Belum ada cadangan database dalam 36 jam terakhir.** | Pastikan PC menyala pukul 21.30, saat cadangan otomatis berjalan |
| **Data cabang masih disalin dari cloud (N%).** | Biarkan PC menyala sampai 100% |

:::caution[Jangan cabut PC sebelum datanya terkirim]
Mencabut atau mengganti PC cabang saat masih ada data yang belum terkirim membuat data itu hilang. Pastikan halaman Sinkronisasi Edge tidak menampilkan data tertunda lebih dulu.
:::

Masih bermasalah? [Hubungi dukungan](/troubleshooting/hubungi-dukungan/) dengan foto halaman Sinkronisasi Edge.
