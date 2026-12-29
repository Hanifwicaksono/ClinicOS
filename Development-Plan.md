# Development Plan: Situs dokumentasi docs.clinicos.my.id

- Dibuat: 29 Des 2026
- Status: **D0–D6 selesai; D2–D6 belum di-commit. Docs di-deploy dari branch `staging` (pindah ke `main` setelah staging dirilis). Berikutnya D3: panduan P0.**
- Tujuan: satu tempat resmi untuk syarat & ketentuan, kebijakan privasi, panduan penggunaan, FAQ, dan troubleshooting ClinicOS, yang bisa dibuka tanpa login.
- Referensi gaya: https://docs.vikey.ai/agents/pasang-otomatis/ (Astro Starlight: sidebar per bagian, langkah bernomor, tab, kotak catatan, tabel "Masalah umum", tautan Sebelumnya/Selanjutnya, pencarian, mode gelap).
- Plan sebelumnya (perbaikan bug uji PC cabang di VM, B1–B13) ada di riwayat git, commit `76ed278`.

## 1. Keputusan

| No | Keputusan | Alasan |
| --- | --- | --- |
| K1 | Dibangun dengan **Astro Starlight**, di folder baru `docs-site/` di repo ini | Sama dengan referensi. Panduan berupa file Markdown, jadi bisa diperbarui di commit yang sama dengan fiturnya |
| K2 | Di-hosting di **VPS yang sama** sebagai file statis, deploy otomatis lewat GitHub Actions | Tanpa layanan baru. Situs statis hampir tidak memakai RAM |
| K3 | Halaman legal: **draf disusun di sini, wajib dicek ahli hukum** sebelum dipakai | Draf bukan nasihat hukum. Selama belum dicek, tiap halaman legal bertanda **DRAF** |
| K4 | Pembaca: **owner & admin klinik, staf (resepsionis, dokter), dan pasien** | Tiap kelompok punya bagian sendiri di sidebar |
| K5 | Bahasa Indonesia saja | Semua pengguna sasaran berbahasa Indonesia. Bahasa Inggris menyusul bila perlu |

## 2. Usulan isi (peta situs)

Prioritas: **P0** wajib ada saat situs dibuka, **P1** menyusul segera, **P2** bila sempat.

### Mulai
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Pengenalan | Apa itu ClinicOS, untuk siapa, kartu "Mulai dari mana" per peran | P0 |
| Mulai cepat untuk owner | Dari daftar sampai klinik siap dipakai dalam satu halaman ringkas | P0 |
| Peran dan hak akses | Owner/admin, resepsionis, dokter, pasien: siapa bisa apa | P1 |
| Kebutuhan perangkat | Browser yang didukung, internet, printer, tablet, PC cabang | P1 |

### Owner & admin klinik
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Daftar dan verifikasi email | Daftar di `/register/clinic`, verifikasi, masuk dengan Google | P0 |
| Setup klinik | Profil klinik, Cabang Utama, langkah-langkah di halaman setup | P0 |
| Paket dan langganan | Free, trial, berbayar; pembayaran DOKU; kuota dan masa berlaku; apa yang terjadi saat langganan habis (hanya baca) | P0 |
| Layanan dan tarif | Menambah layanan, harga, durasi | P0 |
| Dokter dan jadwal praktik | Menambah dokter, jadwal, kuota, dokter berhalangan | P0 |
| Staf | Mengundang resepsionis, menonaktifkan staf, reset password | P0 |
| Cabang | Menambah cabang, staf per cabang | P1 |
| Halaman publik klinik | Alamat halaman booking, membagikannya ke pasien | P1 |
| Add-on Odontogram | Apa itu, cara membeli | P2 |
| Laporan dan ekspor | Laporan pendapatan dan kunjungan, ekspor | P1 |
| Audit log | Membaca riwayat aktivitas | P2 |

### PC cabang (mode offline)
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Apa itu mode offline | Cara kerja PC cabang dengan bahasa awam; apa yang tetap jalan saat internet mati dan apa yang tidak | P0 |
| Memasang PC cabang | Unduh installer, peringatan biru Windows ("More info → Run anyway"), progress bar, "Hubungkan PC ini" | P0 |
| Tablet dan komputer lain | Tombol "Buka PC cabang", ikon di layar utama, `http://clinicos` | P0 |
| Lampu status dan sinkronisasi | Arti hijau/kuning/merah, halaman Sinkronisasi Edge, konflik | P0 |
| Memperbarui dan mengganti PC | Menjalankan installer versi baru, ganti PC, cabut PC | P1 |
| Cadangan dan keamanan data | Cadangan harian, BitLocker | P1 |

### Resepsionis
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Mendaftarkan pasien | Pasien baru, cari pasien, nomor RM, pasien ganda | P0 |
| Booking dan antrean | Walk-in, check-in, panggil, nomor antrean A/B, layar TV antrean | P0 |
| Ganti jadwal dan dokter berhalangan | Reschedule, ganti dokter | P1 |
| Kasir dan tagihan | Membuat tagihan, pembayaran, refund, cetak dokumen | P0 |
| Tutup kas | Cara dan kapan; di cloud, bukan di PC cabang | P1 |

### Dokter
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Memeriksa pasien | Panggil antrean, mulai periksa, jeda | P0 |
| Rekam medis (RME) | SOAP, tanda vital, foto, diagnosis, tindakan, simpan draft, finalisasi | P0 |
| Resep | Membuat dan menerbitkan resep | P0 |
| Tindak lanjut | Follow-up dan serah terima pasien | P2 |

### Pasien
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Booking online | Memilih dokter dan jam, kode booking, membatalkan | P0 |
| Melihat antrean | Status antrean dan perkiraan waktu | P1 |
| Akun pasien | Daftar, masuk, riwayat | P1 |
| Data saya | Hak pasien atas data, cara meminta salinan atau koreksi (lewat klinik) | P1 |

### FAQ
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| FAQ umum | Harga, uji coba, berapa staf, data disimpan di mana, bisa dipakai di HP | P0 |
| FAQ data dan keamanan | Siapa bisa melihat RME, enkripsi, cadangan, apa yang terjadi bila berhenti berlangganan | P0 |
| FAQ PC cabang | Perlu beli PC baru? Internet mati berapa lama? Listrik mati? | P0 |

### Troubleshooting
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Tidak bisa masuk | Lupa password, email belum diverifikasi, akun dinonaktifkan | P0 |
| Pembayaran langganan | Pembayaran sudah tapi paket belum aktif | P0 |
| Installer PC cabang gagal | Tiap pesan gagal installer dan cara mengatasinya (port 80 terpakai, dll.), lokasi `install.log` | P0 |
| PC cabang tidak sinkron | Lampu kuning/merah, "PC belum sinkron", waktu PC salah | P0 |
| Tablet tidak bisa membuka PC cabang | WiFi berbeda, IP berubah, firewall | P0 |
| Realtime dan antrean tidak bergerak | Peringatan "Koneksi realtime terganggu" dan "Akses realtime telah berubah" | P1 |
| Menghubungi dukungan | Kanal kontak, data yang perlu dikirim (foto layar, `install.log`) | P0 |

### Legal (semua bertanda DRAF sampai dicek ahli hukum)
| Halaman | Isi | Prioritas |
| --- | --- | --- |
| Syarat dan Ketentuan | Layanan, akun, langganan dan pembayaran, kewajiban klinik, larangan, batas tanggung jawab, penghentian, hukum yang berlaku | P0 |
| Kebijakan Privasi | Data yang dikumpulkan (owner, staf, pasien), tujuan, dasar pemrosesan menurut UU PDP No. 27/2022, penyimpanan, pihak ketiga (DOKU, Google, Cloudflare), cookie dan Google Analytics, hak subjek data, kontak | P0 |
| Perjanjian Pemrosesan Data | Klinik sebagai pengendali data, ClinicOS sebagai prosesor; keamanan, sub-prosesor, pemberitahuan kebocoran, pengembalian dan penghapusan data | P1 |
| Langganan dan pengembalian dana | Masa langganan, perpanjangan, kapan dana dikembalikan | P1 |
| Rekam medis dan masa simpan | Kewajiban klinik menurut aturan rekam medis elektronik (Permenkes 24/2022), ekspor data saat berhenti | P1 |

## 3. Bentuk halaman

Mengikuti referensi, ditambah foto layar karena pembacanya bukan orang teknis:

- Judul, satu paragraf "halaman ini untuk siapa dan hasilnya apa".
- **Langkah** bernomor, satu tindakan per langkah, dengan foto layar dari data demo di testing.clinicos.my.id (tanpa data pasien asli).
- Kotak catatan untuk hal yang sering salah (misalnya peringatan biru Windows).
- Tabel **Masalah umum**: gejala → penyebab → cara mengatasi.
- Tautan Sebelumnya/Selanjutnya, daftar isi "Di halaman ini", pencarian (bawaan Starlight).
- Tiap halaman menulis tanggal pembaruan terakhir.

## 4. Teknis

- **Folder:** `docs-site/` dengan `package.json` sendiri (Astro + Starlight). Tidak menyentuh dependensi aplikasi Laravel.
- **Tampilan:** warna merek `#287F78`, logo ClinicOS, font yang sama dengan aplikasi.
- **Alamat:** `docs.clinicos.my.id`. DNS sudah lewat Cloudflare dan sertifikat wildcard sudah mencakupnya.
- **nginx:** blok `server_name docs.clinicos.my.id` khusus, berisi file statis dari `/var/www/clinicos-docs`. Blok ini wajib ada: sekarang wildcard `*.clinicos.my.id` menganggap `docs` sebagai klinik.
- **Deploy:** workflow GitHub Actions baru, jalan saat `docs-site/**` berubah di `main`: build lalu kirim hasilnya ke VPS. Workflow deploy aplikasi diberi `paths-ignore: docs-site/**`, supaya mengubah panduan tidak men-deploy ulang aplikasi.
- **Pratinjau:** `npm run dev` di `docs-site/`. Pratinjau di testing tidak dibuat dulu.

## 5. Tautan dari aplikasi

| Tempat | Tautan |
| --- | --- |
| Form daftar klinik (`register-clinic`) | "Syarat dan ketentuan" dan "kebijakan privasi" jadi tautan ke halaman legal. Sekarang owner diminta setuju tanpa bisa membacanya |
| Footer halaman depan dan halaman publik klinik | Syarat, Privasi, Bantuan |
| Menu aplikasi staf | "Bantuan" ke docs |
| Halaman Mode offline dan pesan gagal installer | Ke halaman memasang PC cabang dan troubleshooting installer |

## 6. Fase

| No | Langkah | Selesai bila | Status |
| --- | --- | --- | --- |
| D0 | Kerangka Starlight di `docs-site/`, tema ClinicOS, sidebar sesuai bagian 2 (halaman kosong bertanda "segera") | `npm run build` lulus, tampilan dicek | Selesai: 51 halaman, pencarian, tema hijau ClinicOS |
| D1 | Hosting: blok nginx, folder VPS, workflow deploy, `paths-ignore` di workflow aplikasi | docs.clinicos.my.id terbuka, produksi aplikasi tidak terganggu | Selesai: nginx `clinicos-docs`, folder `/var/www/clinicos-docs`, workflow `deploy-docs.yml` |
| D2 | Draf legal P0 (Syarat dan Ketentuan, Kebijakan Privasi), bertanda DRAF | Siap dikirim ke ahli hukum | Draf selesai, data diisi; ditambah halaman Langganan dan pengembalian dana. Sisa `[PERIKSA]`: daftar pihak ketiga, transfer luar negeri, ekspor saat hanya baca |
| D3 | Panduan P0 owner, PC cabang, resepsionis, dokter, pasien | Tiap halaman P0 berisi langkah dan foto layar | Selesai tanpa foto layar: PC cabang (4), owner (6), resepsionis (4), dokter (3), pasien (3), Mulai cepat, Menghubungi dukungan. Foto layar menyusul |
| D4 | FAQ dan troubleshooting P0, termasuk semua pesan gagal installer | Tiap pesan gagal punya cara mengatasinya | Selesai: 3 FAQ dan 7 halaman troubleshooting P0/P1. Temuan: database cloud belum punya cadangan otomatis |
| D5 | Tautan dari aplikasi (bagian 5) | Tautan di form daftar menuju halaman legal | Selesai (belum di-commit): form daftar klinik dan pasien, footer halaman depan dan halaman publik klinik, menu Bantuan, halaman Mode offline, pesan gagal installer (installer belum dibangun ulang) |
| D6 | Halaman P1 dan P2 | Sesuai bagian 2 | Selesai tanpa foto layar (14 halaman). Temuan: mencabut PC cabang tidak tercatat di audit log. Halaman legal Rekam medis menandai `[PERIKSA]` soal ekspor saat hanya baca |

Urutan: **D0 → D1 → D2 → D3 → D4 → D5**, lalu D6. D2 bisa dikerjakan bersamaan dengan D3.

## 7. Yang perlu dijawab pengguna

1. **Kanal dukungan:** WhatsApp, email, atau keduanya? Alamat/nomornya?
2. **Identitas penyedia** untuk halaman legal: nama badan usaha (PT/CV/perorangan), alamat, email kontak privasi.
3. **Kebijakan pengembalian dana** langganan: ada atau tidak, dan syaratnya.
4. ~~Penyedia AI Voice Scribe~~: tidak perlu. Fitur Voice Scribe belum tersedia, jadi semua isinya dihapus dari docs (29 Des 2026).
5. Siapa ahli hukum yang mengecek draf, dan apakah halaman legal boleh tayang bertanda DRAF sebelum dicek.

## 8. Risiko

- Halaman legal yang tayang sebelum dicek ahli hukum bisa mengikat secara keliru. Tanda DRAF saja tidak menghapus risiko itu.
- Panduan cepat usang bila fitur berubah. Aturan kerja: perubahan fitur yang terlihat pengguna ikut memperbarui halaman panduannya di commit yang sama.
- Foto layar harus dari data demo. Data pasien asli tidak boleh masuk ke foto layar.
