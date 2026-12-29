---
title: "FAQ data dan keamanan"
description: "Siapa bisa melihat RME, enkripsi, cadangan, dan data saat berhenti berlangganan."
sidebar:
  order: 2
---

### Siapa yang bisa melihat rekam medis pasien?

Hanya **dokter** di klinik itu. Resepsionis dan kasir tidak bisa membuka isi catatan pemeriksaan; mereka hanya melihat data yang dibutuhkan untuk pendaftaran dan tagihan. Klinik lain tidak bisa melihat data klinik Anda.

### Apakah perubahan data tercatat?

Ya. Perubahan penting tercatat di **audit log**: siapa, kapan, dan apa yang diubah. Rekam medis yang sudah final tidak bisa ditimpa; perubahannya disimpan sebagai versi baru beserta alasannya.

### Apakah koneksinya aman?

Semua koneksi ke ClinicOS di internet memakai HTTPS. Kata sandi disimpan dalam bentuk hash, bukan teks asli.

### Siapa pemilik data pasien?

**Klinik.** Klinik adalah pengendali data pasien; ClinicOS hanya memprosesnya untuk menjalankan layanan. Lihat [Kebijakan Privasi](/legal/kebijakan-privasi/).

### Apakah ClinicOS menjual data atau memakainya untuk iklan?

Tidak.

### Apa yang terjadi pada data bila berhenti berlangganan?

Akun menjadi hanya baca. Data Klinik disimpan selama 120 hari setelah langganan berakhir, lalu dihapus. Lihat [Syarat dan Ketentuan](/legal/syarat-dan-ketentuan/).

### Bagaimana dengan data di PC cabang?

PC cabang menyimpan salinan data klinik dan mencadangkannya otomatis setiap malam. Karena PC itu ada di klinik, klinik bertanggung jawab atas keamanan fisiknya. Aktifkan **BitLocker** di PC cabang supaya data tetap aman bila PC hilang atau dicuri.

### Pasien ingin melihat atau mengoreksi datanya. Bagaimana?

Pasien mengajukan permintaan ke klinik tempat ia berobat. Klinik dapat menghubungi kami bila butuh bantuan. Lihat [Data saya](/pasien/data-saya/).
