# Development Plan: Setup PC cabang yang mudah

- Dibuat: 25 Des 2026
- Status: **Fase A–C selesai; Fase D.1–D.2 ditulis (25 Des 2026, belum di-commit).** D.3 (uji PC Windows bersih) dan Fase E belum. `.exe` pertama (testing, 160 MB) berhasil dibangun 25 Des 2026 dari snapshot perubahan yang belum di-commit; belum pernah dijalankan. Installer disimpan di GitHub Releases (8.2). B.3 dan C.3 belum dicoba di PC Windows sungguhan; ikon layar utama belum dicoba di tablet. IP asli pengunjung kini dibaca dari Cloudflare (`bootstrap/app.php`). Tombol unduh menunggu `EDGE_INSTALLER_URL` (keputusan 8.2). `public_ip` masih alamat Cloudflare sampai real IP disetel (sebelum Fase C).
- Dasar kerja: branch `staging` (berisi offline-first Fase 0–6, commit `8a0d1bd`, dan workflow deploy staging). Plan offline-first yang lama ada di riwayat git commit itu.
- Tempat uji: https://testing.clinicos.my.id (deploy otomatis dari branch `staging`).

## 1. Tujuan

Owner klinik non-teknis bisa memasang PC cabang sendiri, tanpa terminal, kode, atau alamat IP:

> **Klik "Unduh" di cloud → jalankan installer di PC cabang → login dengan akun owner → pilih cabang → selesai.**
> Tablet dan komputer lain di klinik menemukan PC cabang sendiri.

Ukuran berhasil: di cabang percontohan, owner memasang PC dalam **kurang dari 30 menit tanpa bantuan teknisi**. Waktu menunggu salinan data tidak dihitung.

## 2. Keputusan

| No | Keputusan | Tanggal |
| --- | --- | --- |
| K1 | **Sertifikat code-signing tidak dipakai dulu.** Installer tidak bertanda tangan, dan panduan menjelaskan peringatan Windows SmartScreen ("More info → Run anyway") | 25 Des 2026 |
| K2 | Kode pasang PC (`edge:activate`) **tetap ada** sebagai jalan cadangan untuk owner yang login dengan Google (tidak punya password) dan untuk teknisi | 25 Des 2026 |
| K3 | Pembaruan otomatis PC cabang tetap ditunda sampai setelah pilot (keputusan 22 Des 2026) | 22 Des 2026 |

## 3. Alur sekarang vs target

| Langkah | Sekarang | Target |
| --- | --- | --- |
| Menyiapkan installer | Mengisi hash di `versions.psd1`, `make-release.ps1`, menyalin folder | Unduh satu file dari cloud |
| Memasang | PowerShell sebagai Administrator, perintah panjang | Double-click `ClinicOS-Cabang-Setup.exe`, Next → Selesai |
| Menghubungkan ke cloud | Buat kode di halaman Cabang, ketik kode di perintah | Browser di PC terbuka sendiri: login akun owner, pilih cabang |
| Memantau | Halaman login PC atau `/edge/sync` di PC | Halaman "Mode offline" di cloud: status tiap cabang langsung terlihat |
| Tablet terhubung | Teknisi mengetik IP, router diatur IP tetap | Tablet membuka ClinicOS seperti biasa, lalu diarahkan ke PC cabang dan dibuatkan ikon |

## 4. Rancangan

### 4.1 Laporan rutin PC cabang ke cloud (dasar fase A dan C)

Setiap sinkron, PC cabang mengirim ringkasan kondisinya lewat endpoint bertanda tangan `POST /edge-sync/heartbeat`. Isinya:
- progres salinan awal (%);
- jumlah data menunggu terkirim;
- lampu status (hijau, kuning, merah) dan alasannya, diambil dari `EdgeHealth`;
- alamat LAN, versi protokol, dan versi aplikasi.

Cloud menyimpannya di kolom baru `edge_nodes.status` (JSON), bersama `edge_nodes.public_ip`: IP publik yang terlihat cloud saat PC itu sinkron.

### 4.2 Aktivasi lewat login (fase B)

1. Installer memasang tanpa kode. PC cabang yang belum terhubung mengarahkan semua halaman ke halaman lokal **"Hubungkan PC ini"** (`/edge/connect`).
2. Owner mengisi email dan password akun cloud-nya. PC cabang meneruskannya **langsung ke cloud lewat HTTPS** (`POST /edge-sync/connect`). Password tidak pernah disimpan di PC.
3. Cloud memeriksa:
   - akun aktif, email terverifikasi, dan berperan Clinic Admin dengan izin `clinic.update`;
   - langganan klinik aktif.

   Kalau lolos, cloud membalas daftar cabang klinik itu.
4. Owner memilih cabang. Cloud mendaftarkan node lewat `EdgeNodeRegistrar::register`, sama seperti kode pasang, lalu membalas key dan secret. PC menulis `.env` dengan logika yang sama seperti `edge:activate`, kemudian salinan awal dimulai.
5. Kalau cabang itu sudah punya PC aktif, ditampilkan pilihan **"Ganti PC lama"**. Pilihan ini mencabut node lama, lalu mendaftarkan yang baru, dengan konfirmasi jelas.
6. Keamanan:
   - batas percobaan (throttle per IP dan per email);
   - audit log `edge.node.connected`;
   - cloud wajib `https://`, kecuali mode lokal untuk pengembangan;
   - halaman connect hanya muncul selama PC belum terhubung.

### 4.3 Halaman "Mode offline" di cloud (fase A)

- Langkah ke-5 di `/onboarding/setup` bertanda **opsional**, jadi tidak menghalangi onboarding selesai. Langkah ini juga bisa dibuka dari menu admin.
- Satu kartu per cabang. Statusnya diperbarui otomatis lewat polling, seperti indikator Edge yang sudah ada:
  - belum ada PC;
  - menyalin data N%;
  - siap;
  - perlu perhatian (dengan alasannya);
  - tidak sinkron sejak X.
- Isi halaman:
  - tombol **Unduh installer** dan petunjuk 3 langkah bergambar;
  - tombol **Cabut PC**;
  - kode pasang sebagai cadangan, disembunyikan di "Cara lain".
- Kolom PC cabang di halaman Cabang (Fase 5 lama) dipindah ke halaman ini, supaya semua urusan PC cabang ada di satu tempat.

### 4.4 Tablet menemukan PC cabang (fase C)

1. **Cloud mengarahkan.** Staf membuka ClinicOS di cloud dan login. Kalau semua syarat ini terpenuhi, cloud menampilkan layar **"Cabang ini memakai PC lokal"** dengan tombol **Buka PC cabang**, yang membuka alamat LAN dari heartbeat:
   - IP publik browser sama dengan `public_ip` PC cabang aktif klinik itu;
   - staf terdaftar di cabang tersebut.
2. **Ikon di layar utama.** PC cabang punya manifest web (nama "ClinicOS Cabang", ikon, `start_url` `/`). Setelah login di PC cabang pertama kali, muncul petunjuk "Tambahkan ke layar utama" untuk Android dan iPad. Ikon itu selalu membuka PC cabang, termasuk saat internet mati.
3. **Nama tetap untuk komputer Windows.** Installer menawarkan mengganti nama komputer menjadi `CLINICOS`, sehingga komputer lain cukup membuka `http://clinicos`. Ini butuh restart, dan tidak diandalkan untuk tablet.
4. Batasan yang diterima:
   - **IP publik bersama (CGNAT):** layar ini bisa muncul untuk staf klinik yang sama di jaringan lain. Dampaknya kecil, karena tombolnya hanya membuka alamat LAN yang tidak bisa dijangkau dari luar.
   - **Login ulang:** staf login satu kali di PC cabang karena alamatnya berbeda.

### 4.5 Installer satu file (fase D)

- `ClinicOS-Cabang-Setup.exe` dibuat dengan **Inno Setup** di mesin pembuat rilis. Ini alat build, bukan dependensi aplikasi; lihat 8.1.
- Isinya: PHP, MariaDB, Caddy, NSSM, dan paket aplikasi. Versi dan hash-nya dikunci sekali saat build oleh pengelola rilis (`versions.psd1`), jadi pemasangan tidak mengunduh apa pun dari situs pihak ketiga.
- Cara kerjanya:
  - menjalankan `install.ps1` yang sudah ada secara senyap, dengan progres "Memasang… 3/6";
  - selesai dengan membuka browser ke `http://localhost/edge/connect`;
  - menjalankan ulang `.exe` versi baru berarti memperbarui (perilaku Fase 5 lama tetap).
- Tanpa sertifikat (K1): panduan menampilkan foto layar SmartScreen dan cara melanjutkannya.
- Cek lisensi sebelum dibagikan:
  - PHP License;
  - MariaDB GPLv2 (wajib menyertakan tautan source);
  - Caddy Apache-2.0;
  - NSSM public domain.

## 5. Fase

### Fase A — Laporan PC cabang dan halaman "Mode offline"

| No | Langkah | Selesai bila |
| --- | --- | --- |
| A.1 | Migrasi `edge_nodes.status` (JSON) dan `public_ip`, endpoint `/edge-sync/heartbeat`, dipanggil `edge:sync` setiap putaran | Cloud tahu progres, lampu, dan alamat LAN tiap PC |
| A.2 | Halaman "Mode offline" per cabang dengan status otomatis, unduh, cabut, dan kode cadangan | Owner melihat "Menyalin data 60%" berubah jadi "Siap" tanpa membuka PC |
| A.3 | Langkah opsional ke-5 di `/onboarding/setup` dan tautan dari dashboard admin | Owner baru menemukan fitur ini tanpa diberi tahu |

### Fase B — Aktivasi lewat login

| No | Langkah | Selesai bila |
| --- | --- | --- |
| B.1 | Endpoint cloud `/edge-sync/connect`: periksa akun, daftar cabang, daftarkan node, ganti PC lama | Test: akun bukan admin, salah password, klinik lain, dan langganan mati ditolak |
| B.2 | Halaman lokal `/edge/connect` dan pengalihan saat PC belum terhubung | PC baru langsung menampilkan halaman login owner |
| B.3 | `install.ps1` tidak lagi mewajibkan `-ActivationCode`; tanpa kode, aktivasi lewat halaman connect | Pemasangan tanpa kode lulus di PC uji |

### Fase C — Tablet menemukan PC cabang

| No | Langkah | Selesai bila |
| --- | --- | --- |
| C.1 | Layar "Cabang ini memakai PC lokal" di cloud | Tablet di WiFi cabang yang membuka alamat cloud diarahkan ke PC cabang |
| C.2 | Manifest web dan petunjuk "Tambahkan ke layar utama" di PC cabang | Ikon di tablet membuka PC cabang saat internet mati |
| C.3 | Opsi nama komputer `CLINICOS` di installer | Laptop Windows di LAN bisa membuka `http://clinicos` |

### Fase D — Installer satu file

| No | Langkah | Selesai bila |
| --- | --- | --- |
| D.1 | Isi versi dan hash di `versions.psd1`, skrip Inno Setup, build `.exe` dari `make-release.ps1` | Satu file `.exe` dihasilkan dari satu perintah |
| D.2 | Cara mengunduh dari halaman "Mode offline" (lihat 8.2) | Tombol Unduh memberi `.exe` versi terbaru |
| D.3 | Uji di PC Windows 10 dan 11 bersih, termasuk port 80 yang sudah terpakai dan pembaruan | Lulus tanpa langkah manual |

### Fase E — Panduan dan pilot

| No | Langkah | Selesai bila |
| --- | --- | --- |
| E.1 | Perbarui `PANDUAN-STAF.md`, README installer, dan `UJI-LAPANGAN.md` mengikuti alur baru, dengan foto layar (termasuk SmartScreen) | — |
| E.2 | Owner percontohan memasang sendiri dengan testing.clinicos.my.id sebagai cloud, lalu menjalankan skenario S1–S6 | Kurang dari 30 menit tanpa teknisi (bagian 1) |

Urutan pengerjaan: **A → B → C → D → E**. A dan B bisa diuji tanpa installer, memakai laptop sebagai PC cabang seperti uji manual sekarang.

## 6. Verifikasi

Test baru (feature test cloud + Edge dalam satu proses, seperti `EdgeRowSyncTest`):
- Heartbeat tersimpan dan halaman "Mode offline" menampilkan progres serta lampu yang benar.
- Connect ditolak untuk:
  - akun Receptionist atau Doctor;
  - salah password;
  - email belum terverifikasi;
  - akun nonaktif;
  - langganan tidak aktif;
  - percobaan berulang (throttle).
- Connect berhasil, salinan awal berjalan, dan `/edge/connect` tidak bisa dibuka lagi setelah PC terhubung.
- "Ganti PC lama" mencabut node lama: kiriman node lama ditolak.
- Layar pengarah hanya muncul untuk staf klinik dan cabang yang benar dengan IP publik yang sama.

Checklist per PR:
- [ ] Test terkait lulus, lalu full suite lulus sebelum commit.
- [ ] `vendor/bin/pint --dirty --format agent` dan `npm run build`.
- [ ] Dicoba di testing.clinicos.my.id (push ke `staging`).
- [ ] Cloud tanpa PC cabang berperilaku sama seperti sebelumnya.

## 7. Risiko

- **Password owner melewati PC cabang.** Mitigasi:
  - diteruskan langsung lewat HTTPS dan tidak disimpan maupun ditulis ke log;
  - throttle dan audit log.

  Kode pasang tetap tersedia untuk yang tidak nyaman.
- **SmartScreen membuat owner ragu** tanpa sertifikat (K1). Mitigasi: foto layar di panduan dan di halaman unduh. Dievaluasi lagi setelah pilot.
- **Antivirus memblokir installer tanpa tanda tangan.** Mitigasi: uji dengan Windows Defender di D.3, dan catat langkah pengecualian bila perlu.
- **IP LAN PC berubah** (DHCP). Mitigasi: heartbeat selalu mengirim alamat terbaru. Ikon di tablet yang memakai IP lama perlu dibuat ulang; petunjuk ada di halaman PC cabang. Nama `CLINICOS` membantu untuk komputer Windows.
- **Ukuran unduhan besar** (PHP, MariaDB, dan aplikasi). Mitigasi: unduh sekali, dan pembaruan memakai file yang sama.

## 8. Perlu keputusan

1. **Inno Setup** sebagai alat build installer (gratis, dipasang di mesin pembuat rilis, bukan dependensi aplikasi). Setuju? ya
2. **Tempat menyimpan file installer:**
   - GitHub Releases (repo publik, tanpa beban VPS); atau
   - file di VPS yang disajikan cloud (bisa dibatasi untuk owner yang login). (sarankan)
3. **Nama komputer `CLINICOS`:** ditawarkan sebagai pilihan di installer (ya), atau dilakukan otomatis?
