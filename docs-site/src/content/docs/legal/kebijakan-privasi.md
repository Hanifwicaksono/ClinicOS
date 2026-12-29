---
title: "Kebijakan Privasi"
description: "Data apa yang dikumpulkan ClinicOS, untuk apa, dengan siapa dibagikan, dan hak Anda atas data tersebut."
sidebar:
  order: 2
---

:::caution[DRAF, belum berlaku]
Dokumen ini masih draf dan **belum diperiksa ahli hukum**. Isinya belum mengikat dan bisa berubah. Bagian bertanda `[ISI: …]` masih menunggu data.
:::

Berlaku sejak: `[ISI: tanggal berlaku]`

Kebijakan ini menjelaskan bagaimana ClinicOS mengumpulkan, memakai, menyimpan, dan melindungi data pribadi, sesuai Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP).

## 1. Siapa kami

ClinicOS adalah layanan perangkat lunak manajemen klinik yang dioperasikan oleh `[ISI: nama badan usaha]`, beralamat di `[ISI: alamat]` ("kami").

Kontak urusan privasi: `[ISI: email privasi]`.

## 2. Peran kami atas data

| Data | Pengendali data | Peran ClinicOS |
| --- | --- | --- |
| Data pasien dan rekam medis yang dicatat klinik | **Klinik** | Pemroses data: kami memproses data ini hanya atas perintah klinik |
| Akun owner, admin, dan staf klinik | Kami | Pengendali data |
| Pengunjung halaman publik dan situs ini | Kami | Pengendali data |

Karena klinik adalah pengendali data pasien, **permintaan pasien atas datanya diajukan ke klinik**. Kami membantu klinik memenuhinya. Rincian hubungan klinik dan ClinicOS diatur dalam [Perjanjian Pemrosesan Data](/legal/pemrosesan-data/).

## 3. Data yang kami kumpulkan

### Owner, admin, dan staf klinik
- Nama, email, password (disimpan dalam bentuk hash), peran, dan cabang tempat bekerja.
- Data klinik: nama, alamat, kontak, layanan, tarif, dan jadwal dokter.
- Riwayat aktivitas di aplikasi (audit log), misalnya siapa mengubah data apa dan kapan.
- Data langganan dan pembayaran. Pembayaran diproses DOKU; **kami tidak menyimpan nomor kartu atau data rekening Anda**.

### Pasien (dicatat oleh klinik atau diisi pasien saat booking)
- Identitas: nama, NIK, tanggal lahir, jenis kelamin, alamat, nomor telepon, email, dan nomor rekam medis.
- Data kesehatan: alergi, keluhan dan catatan pemeriksaan (SOAP), tanda vital, diagnosis, tindakan, resep, foto klinis, dan tindak lanjut.
- Data kunjungan: booking, antrean, tagihan, dan pembayaran.
- Rekaman suara pemeriksaan, **hanya bila** klinik memakai fitur Voice Scribe dan pasien menyetujuinya.

Data kesehatan termasuk **data pribadi yang bersifat spesifik** menurut UU PDP, sehingga diperlakukan dengan perlindungan tambahan.

### Data teknis
- Alamat IP, jenis browser, dan catatan server (log) untuk keamanan dan pemecahan masalah.
- Cookie yang dibutuhkan agar Anda tetap masuk (cookie sesi).
- Statistik kunjungan dari Google Analytics, **hanya di halaman depan ClinicOS dan halaman publik klinik**, tidak di dalam aplikasi klinik.

## 4. Untuk apa data dipakai

| Tujuan | Dasar pemrosesan |
| --- | --- |
| Menyediakan layanan ClinicOS kepada klinik: pendaftaran, antrean, rekam medis, resep, kasir | Pelaksanaan perjanjian dengan klinik |
| Mengelola akun, langganan, dan pembayaran | Pelaksanaan perjanjian |
| Mengirim email yang dibutuhkan (verifikasi, reset password, pemberitahuan langganan, pengingat booking) | Pelaksanaan perjanjian |
| Menjaga keamanan, mencegah penyalahgunaan, dan menyimpan audit log | Kepentingan yang sah dan kewajiban hukum |
| Mengubah rekaman suara menjadi draf catatan pemeriksaan (Voice Scribe) | Persetujuan pasien, dicatat oleh klinik |
| Memahami pemakaian halaman publik (Google Analytics) | Kepentingan yang sah |

Kami **tidak menjual** data pribadi dan tidak memakai data pasien untuk iklan.

## 5. Pihak ketiga yang memproses data

| Pihak | Untuk apa | Data yang terlibat |
| --- | --- | --- |
| `[ISI: penyedia server]`, server di Indonesia | Tempat aplikasi dan database berjalan | Semua data layanan |
| Cloudflare | Jaringan, keamanan, dan perlindungan dari serangan | Lalu lintas ke situs, termasuk alamat IP |
| DOKU | Memproses pembayaran langganan | Data transaksi pembayaran |
| Google | Masuk dengan akun Google, pengiriman email, dan Google Analytics | Nama dan email akun Google; isi email; statistik kunjungan halaman publik |
| OpenAI | Mengubah rekaman suara menjadi teks dan draf catatan (Voice Scribe) | Rekaman suara dan transkrip, hanya bila fitur dipakai |

`[ISI/PERIKSA: daftar ini perlu dicocokkan dengan kontrak dan konfigurasi produksi.]`

Beberapa pihak di atas dapat memproses data di luar Indonesia. Bila itu terjadi, kami memastikan perlindungan yang setara sesuai ketentuan transfer data pribadi dalam UU PDP. `[PERIKSA: dasar transfer luar negeri per pihak.]`

## 6. PC cabang (mode offline)

Klinik dapat memasang **PC cabang** agar pelayanan tetap berjalan saat internet mati. Untuk itu, salinan data klinik disimpan di PC milik klinik di lokasi cabang dan disamakan dengan cloud secara otomatis.

PC cabang berada di bawah kendali klinik. Klinik bertanggung jawab atas keamanan fisik PC tersebut. Kami menyarankan agar BitLocker diaktifkan, supaya data tetap aman bila PC hilang.

## 7. Berapa lama data disimpan

| Data | Masa simpan |
| --- | --- |
| Rekam medis | Selama klinik berlangganan, dan sesuai kewajiban klinik menurut peraturan rekam medis elektronik (Permenkes No. 24 Tahun 2022). Lihat [Rekam medis dan masa simpan](/legal/rekam-medis/) |
| Rekaman suara Voice Scribe | Dihapus otomatis 24 jam setelah direkam |
| Transkrip Voice Scribe | Dihapus otomatis setelah 7 hari |
| Draf catatan dari Voice Scribe | Dihapus otomatis setelah 30 hari |
| Akun dan data langganan | Selama akun aktif, lalu `[ISI: masa simpan setelah berhenti]` |
| Audit log dan catatan server | `[ISI: masa simpan log]` |

## 8. Cara kami melindungi data

- Semua koneksi memakai HTTPS.
- Akses dibatasi menurut peran: misalnya resepsionis tidak bisa membuka catatan pemeriksaan yang hanya untuk dokter.
- Setiap perubahan penting tercatat di audit log.
- Draf dari Voice Scribe disimpan terenkripsi.
- Database dicadangkan secara berkala.

Tidak ada sistem yang sepenuhnya bebas risiko. Bila terjadi kegagalan pelindungan data pribadi, kami memberi tahu klinik dan pihak yang berwenang paling lambat **3 × 24 jam** sesuai UU PDP.

## 9. Hak Anda

Sesuai UU PDP, Anda berhak untuk:

- mendapat informasi tentang pemrosesan data Anda;
- mengakses dan meminta salinan data Anda;
- memperbaiki data yang keliru;
- meminta penghapusan data, sepanjang tidak bertentangan dengan kewajiban hukum, misalnya masa simpan rekam medis;
- menarik persetujuan, misalnya untuk Voice Scribe;
- mengajukan keberatan atas pemrosesan tertentu.

**Pasien** mengajukan permintaan ke klinik tempat ia berobat. **Owner dan staf** dapat menghubungi kami di `[ISI: email privasi]`. Kami menanggapi paling lambat `[ISI: jangka waktu tanggapan]`.

## 10. Cookie

ClinicOS memakai cookie sesi agar Anda tetap masuk dan untuk perlindungan formulir. Google Analytics memasang cookie statistik hanya di halaman depan dan halaman publik klinik.

## 11. Anak

Data pasien anak dicatat oleh klinik atas sepengetahuan orang tua atau wali, sesuai ketentuan UU PDP tentang data anak.

## 12. Perubahan kebijakan

Bila kebijakan ini berubah, versi baru dimuat di halaman ini beserta tanggal berlakunya. Perubahan penting kami beritahukan kepada owner klinik lewat email.

## 13. Hubungi kami

`[ISI: nama badan usaha]` · `[ISI: alamat]` · `[ISI: email privasi]`
