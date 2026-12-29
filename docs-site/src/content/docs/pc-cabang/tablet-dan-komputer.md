---
title: "Tablet dan komputer lain"
description: "Membuka ClinicOS dari tablet dan komputer lain lewat PC cabang."
sidebar:
  order: 3
---

Setelah PC cabang siap, semua perangkat staf di cabang membuka ClinicOS **lewat PC cabang**, bukan lewat internet.

Syaratnya satu: perangkat tersambung ke **WiFi atau jaringan yang sama** dengan PC cabang.

## Tablet

1. Sambungkan tablet ke WiFi klinik.
2. Buka ClinicOS seperti biasa dan masuk. Selama di jaringan cabang, muncul kotak **"Di jaringan cabang ini, buka ClinicOS lewat PC cabang…"**.
3. Ketuk **Buka PC cabang**.
4. Di PC cabang muncul petunjuk **Pasang ikon ClinicOS di layar utama tablet ini**. Ikuti petunjuknya:
   - **Android (Chrome):** ketuk menu ⋮ di kanan atas → **Tambahkan ke layar utama**.
   - **iPad (Safari):** ketuk tombol Bagikan → **Tambahkan ke Layar Utama**.
5. Mulai sekarang, buka ClinicOS dari ikon itu. Ikon ini tetap bekerja saat internet mati.

## Komputer Windows lain

- Bila saat memasang Anda mencentang **Ganti nama PC menjadi CLINICOS** dan PC cabang sudah di-restart, buka `http://clinicos` di browser.
- Bila tidak, buka alamat PC cabang, misalnya `http://192.168.1.10`. Alamatnya tertulis di menu **Mode offline** di cloud, bagian **Alamat di jaringan cabang**.

Simpan alamat itu sebagai bookmark.

:::note[Supaya alamat tidak berubah]
Alamat PC cabang bisa berubah bila router dinyalakan ulang. Minta teknisi atau penyedia internet mengatur **IP tetap** untuk PC cabang di router. Bila alamat berubah, ikon di tablet perlu dibuat ulang.
:::

## Masalah umum

| Gejala | Penyebab | Cara mengatasi |
| --- | --- | --- |
| Tombol **Buka PC cabang** tidak muncul | Tablet tidak di WiFi klinik, atau PC cabang belum siap | Sambungkan ke WiFi klinik; cek status di menu **Mode offline** |
| Halaman terus memuat | Tablet di WiFi lain, atau alamat PC berubah | Lihat [Tablet tidak bisa membuka PC cabang](/troubleshooting/tablet/) |
| `http://clinicos` tidak terbuka di tablet | Nama ini sering tidak dikenali di Android | Pakai ikon di layar utama |
