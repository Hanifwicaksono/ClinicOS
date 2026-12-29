---
title: "Perjanjian Pemrosesan Data"
description: "Peran klinik sebagai pengendali data dan ClinicOS sebagai pemroses data."
sidebar:
  order: 3
---

:::caution[DRAF, belum berlaku]
Dokumen ini masih draf dan **belum diperiksa ahli hukum**. Isinya belum mengikat dan bisa berubah. Bagian bertanda `[PERIKSA: …]` masih perlu dipastikan.
:::

Berlaku sejak: 1 Januari 2027

Perjanjian ini bagian dari [Syarat dan Ketentuan](/legal/syarat-dan-ketentuan/) dan mengatur pemrosesan data pribadi pasien yang dicatat Klinik di ClinicOS, sesuai Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP).

## 1. Para pihak dan peran

| Pihak | Peran menurut UU PDP |
| --- | --- |
| **Klinik** | Pengendali data pribadi pasien |
| **Mahasiswa Politeknik Negeri Batam**, pengelola ClinicOS ("kami") | Pemroses data pribadi atas nama Klinik |

## 2. Lingkup pemrosesan

| Hal | Rincian |
| --- | --- |
| Subjek data | Pasien, serta owner dan staf Klinik |
| Jenis data | Identitas, kontak, data kunjungan, tagihan, dan data kesehatan (rekam medis, diagnosis, resep, foto klinis) |
| Tujuan | Menjalankan Layanan ClinicOS untuk Klinik: pendaftaran, antrean, rekam medis, resep, dan kasir |
| Lama | Selama Klinik berlangganan, ditambah masa simpan setelah berhenti sesuai [Syarat dan Ketentuan](/legal/syarat-dan-ketentuan/) |

## 3. Kewajiban kami

1. Memproses data **hanya atas perintah Klinik** dan untuk tujuan di atas.
2. Tidak memakai data pasien untuk kepentingan kami sendiri, iklan, atau dijual.
3. Memastikan staf kami yang mengakses data terikat kewajiban kerahasiaan, dan hanya mengakses bila diperlukan untuk dukungan atau pemeliharaan.
4. Menerapkan pengamanan yang wajar: HTTPS, pembatasan akses menurut peran, audit log, dan kata sandi yang di-hash. `[PERIKSA: cadangan otomatis database cloud belum diatur.]`
5. Membantu Klinik memenuhi permintaan subjek data, misalnya permintaan salinan atau koreksi.
6. Memberi tahu Klinik **paling lambat 3 × 24 jam** sejak mengetahui kegagalan pelindungan data pribadi, beserta informasi yang Klinik perlukan untuk melapor.
7. Saat langganan berakhir, menyimpan data selama masa simpan, lalu menghapusnya, kecuali hukum mewajibkan lain.

## 4. Kewajiban Klinik

1. Memiliki dasar pemrosesan yang sah untuk data pasien, termasuk persetujuan bila diperlukan.
2. Hanya memasukkan data yang diperlukan untuk pelayanan.
3. Mengatur akun dan peran staf dengan benar, serta menonaktifkan akun staf yang berhenti.
4. Menjaga keamanan perangkat Klinik, termasuk [PC cabang](/pc-cabang/cadangan-dan-keamanan/).
5. Menyimpan rekam medis sesuai kewajiban hukumnya. Lihat [Rekam medis dan masa simpan](/legal/rekam-medis/).

## 5. Sub-pemroses

Kami memakai pihak berikut untuk menjalankan Layanan. Daftar lengkap dan fungsinya ada di [Kebijakan Privasi](/legal/kebijakan-privasi/#5-pihak-ketiga-yang-memproses-data).

- VPS Indonesia (server, di Indonesia)
- Cloudflare (jaringan dan keamanan)
- DOKU (pembayaran langganan)
- Google (masuk dengan Google, pengiriman email)

Kami memberi tahu owner Klinik lewat email paling lambat 7 hari sebelum menambah sub-pemroses baru yang memproses data pasien.

## 6. Kontak

Mahasiswa Politeknik Negeri Batam · Jl. Ahmad Yani, Tlk. Tering, Kec. Batam Kota, Kota Batam, Kepulauan Riau 29461 · officialclinicos@gmail.com
