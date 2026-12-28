# Development Plan: Perbaikan bug dari uji PC cabang di VM

- Dibuat: 27 Des 2026
- Status: **8 dari 8 bug diperbaiki dan di-commit (`6740ffb`, ter-deploy ke testing). Installer baru: prerelease `cabang-testing-6740ffb`. Sisa: uji ulang di VM bersih (P5–P7), dijalankan pengguna.**
- Dasar kerja: branch `staging` (commit `c5b5813`, Fase A–D "Setup PC cabang yang mudah"). Plan sebelumnya ada di riwayat git commit itu.
- Tempat uji: VM Hyper-V `PC-Cabang-Uji` (Windows 11 Pro, checkpoint `bersih`), cloud https://testing.clinicos.my.id, installer prerelease `cabang-testing-c5b5813`.

## 1. Ringkasan uji

Uji 27 Des 2026 dengan installer `cabang-testing-c5b5813` di VM bersih. Hasil akhir setelah perbaikan manual di VM:

- PC terhubung lewat "Hubungkan PC ini", salinan awal 100% (337 baris).
- Login staf di PC cabang berhasil, lampu status hijau, dan sinkron otomatis tiap menit berjalan.
- Cloud menampilkan kartu cabang dan banner "Buka PC cabang".

Pemasangan **belum** lulus tanpa langkah manual: dibutuhkan 7 perbaikan tangan di VM.

## 2. Daftar bug

| No | Bug | Gejala di VM | Penyebab | Perbaikan | Status |
| --- | --- | --- | --- | --- | --- |
| B1 | Folder data belum ada | `mariadb-install-db gagal`: *Can't create data directory* | MariaDB hanya membuat folder terakhir, `C:\ClinicOS\data` belum ada | `install.ps1` membuat folder induk dulu | Diperbaiki, belum diuji ulang |
| B2 | Visual C++ Redistributable tidak ikut | `php artisan key:generate gagal` pada pemasangan kedua | **Dugaan:** PHP untuk Windows butuh VC++ yang tidak ada di Windows baru. Belum dikonfirmasi | Sertakan `vc_redist.x64.exe` (14.44.35211, hash dikunci di `versions.psd1`) di installer, pasang senyap sebelum PHP dipakai, lalu cek `php -v` | Diperbaiki, belum diuji ulang |
| B3 | Halaman ditolak 400 | `localhost/edge/connect` → *400 Bad Request* | Laravel hanya menerima host sama dengan `APP_URL` (IP LAN), sedangkan browser membuka `localhost` | `bootstrap/app.php`: di PC cabang, `localhost`, `clinicos`, dan alamat IP dipercaya | Diperbaiki, belum diuji ulang |
| B4 | `APP_KEY` kosong | 500: *No application encryption key* | `.env.edge.example` tidak punya baris `APP_KEY=`; `key:generate` hanya mengganti baris yang ada dan diam-diam tidak menulis | Baris `APP_KEY=` ditambahkan di contoh, dan `install.ps1` membuatnya sebelum `key:generate` | Diperbaiki, belum diuji ulang |
| B5 | Sertifikat HTTPS tidak dipercaya | "Tidak bisa menghubungi cloud"; curl: *unable to get local issuer certificate* | PHP untuk Windows tidak membawa daftar sertifikat. Perbaikan pertama (`CURLSSLOPT_NATIVE_CA`) **gagal** di uji 28 Des: Windows baru belum punya root CA cloud di daftarnya | Installer membawa daftar sertifikat Mozilla dari curl.se (`cacert-2026-12-03.pem`, hash dikunci) dan memasangnya di `php.ini` (`curl.cainfo`, `openssl.cafile`). Cara `NATIVE_CA` dihapus | Diperbaiki ulang, test lulus |
| B6 | Staf tidak punya role | Login ditolak; `role: []` | Role dicocokkan berdasarkan nama, tetapi installer tidak pernah membuat daftar role di PC cabang, jadi penetapan role dilewati diam-diam | `install.ps1` menjalankan `RoleAndPermissionSeeder` setelah migrasi | Diperbaiki, belum diuji ulang |
| B7 | Sinkron otomatis ditolak 401 | Salinan tertahan 0%, lampu merah "tanda tangan tidak valid"; sinkron manual berhasil | Scheduler, queue, dan Reverb membaca `.env` saat menyala (sebelum PC terhubung) dan mewariskannya ke perintah yang mereka jalankan | `EdgeEnvironment::connect` me-restart ketiga layanan setelah menulis `.env` | Diperbaiki, belum diuji ulang |
| B8 | Data RME berlipat di cloud | Riwayat sinkron: `prescription_items` **Ditolak** | Simpan draft menghapus lalu membuat ulang diagnosis, tindakan, tanda vital, dan resep. Hapus item resep ditolak cloud; hapus lainnya lewat query dan tidak tercatat untuk sinkron | `VisitWorkflowService` menghapus lewat model; cloud menerima hapus data tersebut selama RME masih draft | Diperbaiki, test baru lulus |
| B9 | Halaman "Hubungkan PC ini" 404 | Installer `6740ffb` lulus, tapi `localhost/edge/connect` → 404 | Semua rute terikat ke host `APP_URL` (IP LAN), sedangkan browser membuka `localhost`. Perbaikan B3 hanya mempercayai host-nya, rutenya tetap tidak cocok | `routes/web.php`: di PC cabang rute tidak diikat ke host | Diperbaiki, test baru lulus |
| B10 | Staf tidak bisa login setelah PC terhubung | Setelah "Hubungkan", browser membuka login **pasien**; login resepsionis ditolak "Email atau password tidak valid". Progres salinan tetap 0% sampai halaman dimuat ulang | Halaman sesudah terhubung, beranda `/`, dan pengalihan tamu menuju login pasien atau halaman pemasaran; kotak progres tidak memperbarui diri | Di PC cabang semuanya menuju login staf (`/admin`); kotak progres memuat ulang halaman tiap 10 detik sampai 100% | Diperbaiki, test lulus |
| B11 | Finalisasi RME gagal di PC pengganti | "Gagal disimpan"; log: *Duplicate entry 'BILL-1-C1-00000001'* | Penghitung nomor (RM, BILL, FIN, RX) di PC baru mulai dari 1, padahal nomor dari PC lama cabang itu sudah tersalin dari cloud | `DocumentNumberGenerator` melanjutkan dari nomor tertinggi yang sudah tercetak untuk cabang itu | Diperbaiki, test lulus |
| B12 | PC baru langsung berlampu kuning | "Belum ada cadangan database dalam 36 jam terakhir" sejak menit pertama | Cadangan pertama baru berjalan pukul 21:30, tetapi peringatan tidak memperhitungkan umur PC | Peringatan baru muncul bila PC sudah bekerja lebih dari 36 jam tanpa cadangan | Diperbaiki, test lulus |
| B13 | Port 80 dipakai program lain, installer tetap "berhasil" | Uji 28 Des dengan program lain di port 80 (IPv4): installer selesai, `localhost` membuka ClinicOS, tapi `http://172.27.75.45` berputar terus | Caddy tetap mendapat port 80 di IPv6 (`::`), dan `localhost` memakai IPv6 lebih dulu, jadi masalahnya hanya terasa di tablet | Installer mengecek port 80 di awal dan berhenti dengan nama programnya; alasan gagal (`!!!`) tampil di layar installer | Diperbaiki; diuji di VM (`8b6666f`): pesan tampil benar. Halaman akhir masih bilang "sudah terpasang" saat gagal; diperbaiki menyusul |

Catatan lain:
- Uji installer `1a803ce` dari checkpoint `bersih` (28 Des): `localhost` terbuka (B9), login staf, sinkron, dan lampu hijau tanpa cadangan (B12) lulus. Sekali muncul peringatan "Akses realtime telah berubah" (403) di dashboard dokter, padahal izin dokter di PC cabang lengkap; hilang sendiri dan tidak muncul lagi. Penyebab belum diketahui; amati di uji berikutnya.
- `Restart-Service ClinicOS-*` di VM ditolak "Cannot open service". Penyebabnya belum diketahui (kemungkinan PowerShell tidak benar-benar Administrator). Ini berpengaruh pada B7: kalau proses web tidak boleh me-restart layanan, perbaikan B7 tidak jalan.
- Data uji di cloud testing untuk kunjungan yang dicoba di VM kemungkinan memuat item resep ganda akibat B8.

## 3. Plan perbaikan

| No | Langkah | Selesai bila | Status |
| --- | --- | --- | --- |
| P1 | Perbaiki B1, B3–B8 di kode, dengan test untuk B8 | Test terkait lulus | Selesai (51 test terkait lulus) |
| P2 | Konfirmasi penyebab B2 di VM bersih, lalu sertakan dan pasang `vc_redist.x64.exe` di installer | `php -v` jalan di Windows baru tanpa langkah manual | Kode selesai; konfirmasi di VM ikut P5 |
| P3 | Jalankan full suite, lalu commit semua perbaikan ke `staging`, termasuk teks Fase E yang belum di-commit | Full suite lulus, staging ter-deploy | Selesai (661 lulus, 26 skip; `6740ffb`) |
| P4 | Bangun ulang installer dari commit P3, unggah prerelease baru, ganti `EDGE_INSTALLER_URL` di `.env` staging | Tombol Unduh memberi installer baru | Selesai (`cabang-testing-6740ffb`, 184 MB) |
| P5 | Uji ulang di VM dari checkpoint `bersih`: pasang, hubungkan, salinan awal, login staf, lampu hijau | Lulus **tanpa satu pun langkah manual** | Belum |
| P6 | Pastikan restart layanan dari proses web berhasil (B7), atau ganti caranya bila ditolak | Sinkron otomatis jalan langsung setelah terhubung, tanpa restart VM | Belum |
| P7 | Uji lanjutan di VM: internet mati lalu tersambung lagi, simpan draft RME berulang, restart PC, pembaruan installer, port 80 terpakai (IIS) | Data sampai ke cloud sekali saja dan tanpa ganda | Sebagian (installer `6740ffb`): internet mati lalu tersambung, draft RME berulang (B8), dan restart PC lulus. Sisa: pembaruan installer, port 80 terpakai |
| P9 | Tampilan installer: logo ClinicOS, teks Bahasa Indonesia, progress bar per langkah; jendela PowerShell disembunyikan | Owner melihat langkah dan persentase tanpa jendela biru | Kode selesai; dilihat langsung ikut P5 |
| P8 | Bersihkan data uji rusak di cloud testing (opsional) | Kunjungan uji tidak memuat item ganda | Belum |

Urutan: **P2 → P3 → P4 → P5 → P6 → P7**. P8 kapan saja.

## 4. Pelajaran

- Test otomatis tidak menangkap B1–B7. Test berjalan di satu mesin dengan role yang sudah dibuat, tanpa HTTPS sungguhan, tanpa layanan Windows, dan dengan pengecekan host dimatikan. Uji di Windows bersih wajib sebelum setiap rilis installer.
- Beberapa kegagalan "diam" (B4, B6) lebih berbahaya daripada error yang jelas. Installer sebaiknya memeriksa hasilnya sendiri di akhir: `APP_KEY` terisi, role ada, dan sinkron pertama berhasil.
