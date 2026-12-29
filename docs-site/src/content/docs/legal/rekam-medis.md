---
title: "Rekam medis dan masa simpan"
description: "Kewajiban klinik atas rekam medis elektronik dan ekspor data."
sidebar:
  order: 5
---

:::caution[DRAF, belum berlaku]
Dokumen ini masih draf dan **belum diperiksa ahli hukum**. Isinya belum mengikat dan bisa berubah. Bagian bertanda `[PERIKSA: …]` masih perlu dipastikan.
:::

Berlaku sejak: 1 Januari 2027

Halaman ini menjelaskan pembagian tanggung jawab atas rekam medis elektronik (RME) antara Klinik dan ClinicOS.

## 1. Kewajiban Klinik

Menurut Peraturan Menteri Kesehatan No. 24 Tahun 2022 tentang Rekam Medis, fasilitas pelayanan kesehatan wajib menyimpan data rekam medis elektronik **paling singkat 25 tahun sejak kunjungan terakhir pasien** (Pasal 39 ayat 1). `[PERIKSA: cocokkan dengan teks resmi Permenkes.]`

Kewajiban ini ada pada **Klinik**, bukan pada ClinicOS. ClinicOS adalah alat untuk membuat dan menyimpan RME selama Klinik berlangganan.

## 2. Yang disediakan ClinicOS

- RME tersimpan selama langganan Klinik aktif, termasuk saat status hanya baca.
- RME yang sudah final tidak bisa ditimpa. Perubahan disimpan sebagai versi baru beserta pelaku, waktu, dan alasannya.
- Isi RME hanya bisa dibuka dokter di Klinik tersebut.
- Akses dan perubahan penting tercatat di audit log.

## 3. Bila Klinik berhenti berlangganan

1. Akun menjadi **hanya baca**.
2. Data Klinik, termasuk RME, disimpan selama **120 hari**, lalu dihapus.
3. Klinik bertanggung jawab memindahkan RME-nya sebelum masa itu berakhir, agar tetap memenuhi kewajiban masa simpan 25 tahun.

`[PERIKSA: saat ini ekspor data tidak bisa dibuat dalam status hanya baca. Sebelum dokumen ini berlaku, sediakan cara bagi Klinik untuk mengambil seluruh RME-nya setelah berhenti berlangganan.]`

Hubungi **officialclinicos@gmail.com** sebelum berhenti berlangganan untuk mengatur pemindahan data.

## 4. PC cabang

Salinan RME di [PC cabang](/pc-cabang/cadangan-dan-keamanan/) berada di bawah kendali Klinik. Klinik bertanggung jawab atas keamanan PC itu, termasuk mengaktifkan BitLocker.
