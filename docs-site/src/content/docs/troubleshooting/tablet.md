---
title: "Tablet tidak bisa membuka PC cabang"
description: "WiFi berbeda, alamat PC berubah, dan firewall."
sidebar:
  order: 5
---

## Periksa berurutan

1. **Tablet di WiFi yang sama dengan PC cabang?** Data seluler atau WiFi tamu tidak bisa membuka PC cabang.
2. **PC cabang menyala dan ClinicOS berjalan?** Di PC cabang, buka `http://localhost`. Bila halaman ClinicOS muncul, PC-nya beres.
3. **Alamat PC masih sama?** Di cloud, buka menu **Mode offline** dan lihat **Alamat di jaringan cabang**. Bila berbeda dengan alamat di ikon tablet, buat ulang ikonnya. Lihat [Tablet dan komputer lain](/pc-cabang/tablet-dan-komputer/).

## Masalah umum

| Gejala | Penyebab | Cara mengatasi |
| --- | --- | --- |
| Di PC cabang `localhost` terbuka, tetapi tablet terus memuat | Program lain memakai port 80 di PC cabang, atau firewall memblokir | Tutup program seperti XAMPP atau Skype, lalu jalankan ulang installer. Lihat [Installer PC cabang gagal](/troubleshooting/installer-gagal/) |
| Ikon di tablet tiba-tiba tidak bisa dibuka | Alamat PC berubah setelah router dinyalakan ulang | Buat ulang ikon dengan alamat baru, dan minta teknisi mengatur IP tetap untuk PC cabang |
| `http://clinicos` tidak terbuka | Nama ini sering tidak dikenali di tablet Android, atau PC belum di-restart setelah ganti nama | Pakai alamat angka (misalnya `http://192.168.1.10`) atau ikon di layar utama |
| Tombol **Buka PC cabang** tidak muncul di cloud | Tablet tidak keluar ke internet lewat jaringan yang sama dengan PC cabang | Sambungkan ke WiFi klinik; atau buka alamat PC cabang langsung |
