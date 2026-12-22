# ClinicOS — Plan: Offline-First dengan Edge Node per Cabang

- Tanggal: 22 Desember 2026
- Status: **Fase 0 dikerjakan di branch `offline/fase-0` (22 Des 2026): 0.1–0.5 selesai (Domi setuju). Fase 1 (1.1–1.4), Fase 2 (2.1–2.4), Fase 3 (3.1–3.3), Fase 4 (4.1–4.2), Fase 5 (5.1–5.3, 5.5; 5.4 sebagian) selesai di branch yang sama. Fase 6: S1–S6 sudah punya test otomatis; checklist uji lapangan dan panduan staf ada di `installer/edge-windows/`. Uji di PC sungguhan belum dilakukan. Tutup kas hanya di cloud (diputuskan 22 Des 2026). Cakupan tarik: seluruh klinik (keputusan 8.2). Outbox aksi Domi sudah diganti kiriman baris.**
- Acuan: PRD 11.4 (Offline-First), PRD 5 (batasan offline: data medis hanya di server lokal milik klinik, bukan laptop pribadi dokter).
- Rencana sebelumnya (aksesibilitas dan responsivitas, selesai 16 Des 2026) tersimpan di riwayat git file ini.

## 1. Tujuan

Saat internet klinik mati, cabang tetap bisa melayani pasien dari awal sampai akhir: daftar pasien, booking walk-in, antrean, pemeriksaan dan rekam medis, resep, tagihan, dan pembayaran tunai. Begitu internet kembali, semua data tersinkron ke cloud tanpa duplikat dan tanpa kerja manual.

Pengguna sasarannya bukan orang teknis. Karena itu staf tidak perlu tahu sedang online atau offline, dan pemasangan cukup lewat satu installer.

## 2. Keputusan yang sudah diambil (22 Des 2026)

| No | Keputusan | Alasan |
| --- | --- | --- |
| K1 | **Modul yang harus jalan offline:** meja depan (pasien, booking walk-in, antrean), rekam medis dokter (RME, resep), tagihan dan pembayaran tunai | Satu kunjungan bisa selesai tanpa internet |
| K2 | **Satu Edge Node per cabang.** Edge menyimpan data cabangnya ditambah data bersama klinik (pasien, staf, layanan) | Sesuai fitur multi-cabang yang sudah ada |
| K3 | **Pendekatannya Edge Node, bukan PWA.** PC lokal menjalankan ClinicOS yang sama dengan database lokal. Fondasi dari Domi (`edge-sync`) dilanjutkan | Pilihan termudah untuk pengguna non-teknis: UI tidak ditulis ulang, data medis tidak tersimpan di perangkat pribadi (PRD 5) |
| K4 | **Staf cabang selalu bekerja lewat Edge** (alamat lokal). Cloud diperbarui di latar. Owner yang mengakses dari luar klinik dan pasien tetap memakai cloud | Internet mati tidak terasa dan tidak ada yang perlu diganti. Data cabang punya satu penulis utama, jadi konflik jarang terjadi |
| K5 | **Nomor permanen memuat kode cabang.** Contoh: `RM-0001-C2-000123`, `BILL-0001-C2-00000045` | Nomor tidak bentrok dan tidak berubah setelah dicetak |
| K6 | **Seri nomor antrean dibedakan.** Booking online dari cloud memakai prefiks sendiri (mis. `B-001`), walk-in di Edge memakai prefiks cabang (mis. `A-001`) | Nomor tetap tampil saat booking online (PRD PUBLIC-7) |
| K7 | **Edge berjalan di PC Windows milik klinik**, dipasang lewat installer/skrip satu langkah | Perangkat yang umum dimiliki klinik |

## 3. Kondisi saat ini (dicek 22 Des 2026)

### Sudah ada dari `edge-sync` (Domi), dipakai ulang

- `edge_nodes` dengan key/secret, tanda tangan HMAC (`EdgeSignature`, `VerifyEdgeSignature`), dan endpoint cloud `POST /edge-sync/push`.
- `EdgeSyncAgent`: pengiriman per batch, coba ulang bertahap, pemulihan operasi yang macet, ping WAN. Dijadwalkan `edge:sync` tiap menit.
- `QueueActionRunner` + `Idempotency-Key` dari browser: klik ulang aksi antrean tidak tercatat dua kali.
- Halaman `/edge/sync`, indikator koneksi, lencana data pending, dan kartu konflik.
- `.env.edge.example`, `config/edge.php`, dan test untuk semua bagian di atas.

### Celah yang menghalangi offline penuh

| ID | Celah | Bukti |
| --- | --- | --- |
| G1 | Sinkron hanya satu arah (Edge → cloud). Data baru dari cloud (booking online, staf, layanan, jadwal) tidak pernah sampai ke Edge | `EdgeSyncAgent` hanya `push` dan `ping` |
| G2 | Operasi dicocokkan dengan **ID database** (`entity_id`). Kalau dua database membuat baris sendiri-sendiri, ID-nya bentrok | `EdgeSyncReceiver::evaluate` |
| G3 | Yang disinkron hanya 6 aksi status antrean. Pasien baru, booking walk-in, visit, RME, resep, dan tagihan tidak terkirim | `EdgeSyncReceiver::ACTIONS` |
| G4 | Nomor RM, tagihan, dan dokumen dibentuk dari ID auto-increment | `MedicalRecordNumberGenerator`, `PatientBillingService` baris 71 dan 770 |
| G5 | Nomor antrean memakai satu counter per klinik/dokter/tanggal, sehingga booking online dan walk-in bisa mendapat nomor sama | `BookingService` baris 171–242 |
| G6 | Edge Node terikat ke klinik, bukan cabang | `edge_nodes.clinic_id` |
| G7 | Tidak ada model yang memakai soft delete. Penghapusan baris tidak terlihat kalau sinkron hanya membaca `updated_at` | 0 model `SoftDeletes` |
| G8 | Beberapa service menulis lewat `DB::table()` sehingga melewati event model | `BookingService`, `DoctorAvailabilityService`, `DoctorAbsenceController`, `DokuPaymentService`, `VoiceScribeService` |
| G9 | Pemasangan Edge masih manual: `.env` diisi tangan, PHP/MySQL/Reverb/worker/scheduler dipasang sendiri | `.env.edge.example` |

## 4. Rancangan

### 4.1 Topologi

```text
                     Cloud (VPS)
          owner jarak jauh · pasien · booking online
                          ↕  HTTPS + HMAC, tarik & kirim tiap menit
      ┌───────────────────┼───────────────────┐
  Edge Cabang 1       Edge Cabang 2       (cabang tanpa Edge
  PC Windows          PC Windows           tetap pakai cloud)
     ↕ LAN               ↕ LAN
  resepsionis, dokter, kasir, layar antrean TV
```

### 4.2 Pemilik data (siapa yang boleh menulis)

| Kelompok | Tabel (garis besar) | Penulis | Arah sinkron |
| --- | --- | --- | --- |
| Konfigurasi | klinik, pengaturan, cabang, staf + role, dokter, jadwal, absen dokter, layanan + harga, status subscription | Cloud | Cloud → Edge (di Edge hanya baca) |
| Operasional cabang | appointment, queue, visit, RME + revisi, tanda vital, diagnosis, tindakan, resep, tagihan + entri + transaksi + pembayaran tunai, tutup kas | Edge cabang tersebut | Dua arah. Cloud hanya menambah booking online dan pembatalan dari portal pasien |
| Bersama klinik | pasien, alergi | Cloud dan semua Edge | Dua arah, aturan konflik per field (4.5) |
| Hanya tambah | audit log, event alur kunjungan | Siapa saja | Ke cloud |
| Hanya cloud | pembayaran subscription DOKU, AI/voice scribe, ekspor laporan, admin platform, notifikasi WA/email | Cloud | Tidak disinkron |

Di cloud, halaman operasional untuk cabang yang sudah punya Edge menjadi **hanya baca**, dengan banner "Dikelola dari PC cabang". Dengan begitu data cabang hanya punya satu penulis.

### 4.3 Identitas baris dan nomor

- Setiap tabel yang disinkron mendapat kolom `uuid` (ULID, unik). Primary key bigint tetap dipakai secara lokal, jadi route, relasi, dan kode lama tidak berubah.
- Antar database, baris dikenali lewat `uuid`. Saat diterapkan, foreign key diterjemahkan (`patient_uuid` → `patient_id` lokal) memakai **registry sinkron**: satu daftar tabel beserta kolom FK-nya.
- Alternatif yang ditolak: rentang auto-increment per node. Cara ini rapuh di MySQL karena memasukkan ID eksplisit menggeser counter, dan tidak bisa dipakai di SQLite untuk test.
- Nomor bisnis memakai kode cabang (K5) dari counter per cabang, tidak lagi dari ID. Nomor lama tidak diubah.
- Antrean memakai counter per `(cabang, dokter, tanggal, seri)`: seri `online` di cloud, seri `walkin` di Edge (K6).

### 4.4 Mekanisme sinkron

- **Catatan perubahan.** Trait `Syncable` pada model yang disinkron menulis ke tabel `sync_changes` (nomor urut, tabel, uuid, cabang, jenis `upsert`/`delete`, isi baris) dalam transaksi yang sama. Tulisan lewat `DB::table()` ke tabel yang disinkron diganti ke model, atau dicatat manual (G8).
- **Tarik (cloud → Edge).** Edge meminta perubahan sejak kursor terakhirnya, difilter untuk klinik dan cabangnya. Saat pertama dipasang, Edge mengambil *snapshot* penuh secara bertahap lalu beralih ke perubahan inkremental.
- **Kirim (Edge → cloud).** `sync_changes` milik Edge menggantikan outbox aksi Domi dan dikirim lewat pipa `EdgeSyncAgent` yang sudah ada (batch, HMAC, coba ulang, idempotensi per `uuid` + versi).
- Setiap baris membawa `sync_version` (naik setiap diubah) dan `origin_node` agar perubahan tidak memantul balik ke pengirimnya.
- **Versi protokol.** Edge dan cloud bertukar versi skema. Kalau berbeda, sinkron berhenti dengan pesan "PC cabang perlu diperbarui", dan data tetap aman di outbox.

### 4.5 Aturan konflik

| Data | Aturan |
| --- | --- |
| Konfigurasi | Cloud selalu menang |
| Status antrean / appointment | Mengikuti urutan alur. Langkah yang lebih maju menang (mis. check-in di Edge mengalahkan pembatalan portal yang datang belakangan). Pasien diberi tahu bila pembatalannya ditolak. Aksi antrean tetap lewat `QueueActionRunner` |
| Pasien | Per field, yang terakhir diubah menang, dan semua perubahan dicatat di audit. Perubahan bersamaan pada field identitas (nama, NIK, tanggal lahir) masuk antrean tinjau di halaman `/edge/sync`. Calon duplikat diperiksa `PatientDuplicateService` |
| RME, resep | Satu penulis (Edge cabang visit). Data yang sudah final tidak diubah, koreksi lewat revisi. Kalau tetap terjadi tabrakan, kedua versi disimpan dan ditandai untuk dokter |
| Tagihan, pembayaran | Satu penulis. Transaksi hanya bertambah dan tidak pernah ditimpa |
| Hapus | Dikirim sebagai perubahan `delete`. Hapus untuk data klinis dan keuangan ditolak dan masuk antrean tinjau |

### 4.6 Perilaku saat offline

| Fitur | Saat internet mati |
| --- | --- |
| Login staf | Memakai password (hash disinkron ke Edge). Login Google dan reset password menunggu online. Akun yang dinonaktifkan di cloud ikut terblokir pada tarikan berikutnya |
| Realtime antrean dan layar TV | Reverb berjalan di Edge, jadi tetap realtime di LAN |
| Subscription | Edge memakai status terakhir dari cloud. Pelayanan pasien tidak pernah diblokir hanya karena offline |
| Booking online dan portal pasien | Tetap di cloud. Booking baru masuk ke Edge setelah online. Status antrean di portal pasien tertinggal sampai sinkron |
| Notifikasi WA/email, AI scribe, pembayaran DOKU | Tidak tersedia. Tombolnya disembunyikan dengan keterangan "butuh internet". Notifikasi dikirim cloud setelah data tersinkron |

### 4.7 Keamanan

- Data medis di Edge: installer memeriksa dan menyarankan BitLocker. Akses database hanya dari localhost.
- Node bisa dicabut dari cloud. Setelah dicabut, kirim dan tarik ditolak dan Edge berhenti melayani login.
- Setiap Edge hanya menerima data klinik dan cabangnya (filter di server cloud, bukan di Edge).
- Pencadangan: dump lokal tiap malam (7 hari terakhir). Cloud menjadi cadangan utama.

## 5. Fase

Setiap fase dikerjakan di branch sendiri dengan satu PR. **Push ke `main` memicu deploy**, jadi semua perubahan cloud harus aman selama `EDGE_MODE` mati dan merge dilakukan hanya setelah checklist (bagian 6) lengkap.

### Fase 0 — Fondasi identitas dan cabang

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 0.1 | Sepakati dengan Domi: branch `edge-sync` menjadi dasar, dan pembagian kerja selanjutnya | Tertulis di PR pertama |
| 0.2 | Tambah kolom `uuid` ke semua tabel di 4.2, isi baris lama secara bertahap (chunk), lalu jadikan unik | Migrasi aman di data produksi; semua baris punya `uuid` |
| 0.3 | `edge_nodes` mendapat `clinic_branch_id` dan kode cabang (`C2`). Satu cabang hanya boleh punya satu node aktif | G6 hilang |
| 0.4 | Nomor RM, tagihan, dan dokumen memakai counter per cabang dengan kode cabang. Antrean memakai counter per seri | G4 dan G5 hilang; nomor lama tetap |
| 0.5 | Trait `Syncable` + `sync_changes` + registry sinkron. Ganti `DB::table()` pada tabel yang disinkron | Setiap insert/update/delete tercatat (diuji per tabel) |

### Fase 1 — Tarik data cloud → Edge

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 1.1 | Endpoint cloud `GET /edge-sync/pull?cursor=` (HMAC) yang mengembalikan perubahan sesuai klinik dan cabang node | Node cabang lain tidak bisa menarik data yang bukan miliknya (diuji) |
| 1.2 | Snapshot awal bertahap dengan status "Menyiapkan data cabang… 63%" | Edge kosong terisi penuh dan siap dipakai |
| 1.3 | Penerapan perubahan di Edge: terjemahan FK via `uuid`, urutan induk sebelum anak, hapus | Data Edge identik dengan cloud untuk cakupannya |
| 1.4 | Login di Edge memakai salinan akun. Halaman konfigurasi di Edge hanya baca | Staf bisa login dan bekerja tanpa internet |

### Fase 2 — Meja depan offline

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 2.1 | Ganti outbox aksi Domi dengan kiriman baris dari `sync_changes`. Receiver cloud menerapkan per `uuid` dengan aturan 4.5 | G2 dan G3 hilang untuk pasien, appointment, dan queue |
| 2.2 | Daftar pasien, booking walk-in, check-in, panggil, dan batal berjalan offline dan tersinkron | Skenario uji S1 lulus |
| 2.3 | Booking online dari cloud masuk ke antrean Edge dengan seri `B-` | Skenario uji S2 lulus |
| 2.4 | Halaman cloud untuk cabang ber-Edge menjadi hanya baca | Tidak ada jalur tulis ganda |

### Fase 3 — Rekam medis offline

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 3.1 | Visit, RME (autosave, versi, finalisasi, revisi), tanda vital, diagnosis, tindakan, resep, dan resep terbit masuk ke sinkron | Riwayat klinis di cloud sama persis dengan Edge |
| 3.2 | Riwayat medis pasien dari cabang lain tersedia di Edge (tarik untuk pasien yang punya jadwal di cabang ini, plus ambil saat dibuka bila online) | Dokter melihat riwayat lengkap; batas akses dokter tetap berlaku |
| 3.3 | Fitur AI/voice scribe disembunyikan saat offline | Tidak ada tombol yang gagal diam-diam |

### Fase 4 — Tagihan dan pembayaran offline

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 4.1 | Tagihan, entri, transaksi, pembayaran tunai, tutup kas, dan dokumen keuangan masuk ke sinkron | Total pendapatan di dashboard cloud sama dengan Edge setelah sinkron |
| 4.2 | Pembayaran non-tunai online ditandai "butuh internet" | — |

Keputusan 22 Des 2026: tutup kas tetap per klinik dan hanya dilakukan di cloud. PC cabang mencatat pembayaran (tunai, QRIS, transfer dicatat manual) saat offline; halaman tutup kas di cloud memperingatkan bila ada PC cabang yang belum sinkron lebih dari 10 menit. Modul tagihan pasien tidak memakai payment gateway, jadi 4.2 tidak perlu menyembunyikan tombol.

### Fase 5 — Installer Windows dan operasional

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 5.1 | Halaman cloud "Pasang PC cabang" yang membuat **kode aktivasi** sekali pakai. Edge menukar kode ini dengan key/secret, jadi tidak ada `.env` yang diisi tangan | G9 hilang untuk konfigurasi |
| 5.2 | Installer: PHP, MySQL/MariaDB, web server, serta layanan Windows untuk web, queue worker, scheduler, dan Reverb. Semua berjalan otomatis saat PC menyala | PC Windows bersih siap dalam satu kali jalan |
| 5.3 | Halaman status Edge untuk orang awam: lampu hijau/kuning/merah, jumlah data menunggu, alamat dan QR code untuk tablet dokter | Staf tahu kondisi tanpa membaca log |
| 5.4 | Pembaruan otomatis Edge mengikuti versi cloud (paket bertanda tangan), dengan pencadangan sebelum update | Versi protokol tidak pernah tertinggal lama |
| 5.5 | Dump harian lokal dan peringatan disk penuh | — |

Keputusan 22 Des 2026:
- Komponen installer disetujui: PHP, MariaDB, Caddy, dan NSSM. Ketiganya diunduh dari situs resmi dan dicek SHA-256 lewat `installer/edge-windows/versions.psd1`.
- Pembaruan otomatis (5.4) ditunda sampai setelah pilot. Untuk sekarang, pembaruan dilakukan dengan menjalankan ulang installer; database dicadangkan otomatis lebih dulu. Cloud menolak PC cabang yang versi protokolnya berbeda (`EdgeCloudClient::PROTOCOL`) dengan pesan "perlu diperbarui".
- QR code tidak dipakai dulu, supaya tidak menambah dependensi. Halaman status menampilkan alamat LAN dalam huruf besar.

### Fase 6 — Uji lapangan

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 6.1 | Uji "cabut kabel" end-to-end di satu cabang percontohan | Skenario S1–S6 lulus di PC sungguhan |
| 6.2 | Dokumentasi untuk staf (1 halaman bergambar) dan untuk teknisi | — |

## 6. Verifikasi

**Skenario uji** (feature test dengan dua koneksi database, "cloud" dan "edge", dalam satu proses PHPUnit, ditambah uji manual di Fase 6):

| ID | Skenario |
| --- | --- |
| S1 | Internet mati 4 jam: 20 pasien (sebagian baru) didaftarkan, diperiksa, ditagih, dan dibayar. Setelah online, cloud memiliki semuanya tanpa duplikat dan dengan nomor yang sama |
| S2 | Booking online masuk saat Edge online dan saat Edge offline. Nomor `B-` tidak bentrok dengan walk-in |
| S3 | Pasien yang sama diubah di dua cabang saat offline: field non-identitas digabung, field identitas masuk antrean tinjau |
| S4 | Kiriman terputus di tengah batch lalu diulang: tidak ada data ganda (idempotensi) |
| S5 | Staf dinonaktifkan di cloud: setelah tarikan berikutnya, tidak bisa login di Edge |
| S6 | Node cabang lain dan node yang dicabut tidak bisa menarik atau mengirim data |

Checklist per PR:

- [ ] Test terkait lulus, lalu seluruh test suite lulus
- [ ] `vendor/bin/pint --dirty --format agent` dan `npm run build`
- [ ] Migrasi diuji pada salinan data seukuran produksi (backfill `uuid`)
- [ ] Cloud dengan `EDGE_MODE=false` berperilaku sama seperti sebelumnya
- [ ] Diff dibaca ulang dari awal, terpisah dari sesi coding

## 7. Risiko

- **Skala perubahan.** Sekitar 30 tabel masuk sinkron. Setiap tabel butuh test catatan perubahan. Tabel yang terlewat berarti data hilang diam-diam. Mitigasi: registry tunggal ditambah test yang gagal bila ada tabel operasional yang tidak terdaftar atau sengaja dikecualikan.
- **Tulisan di luar model** (`DB::table()`, update massal) tidak tercatat. Mitigasi: audit di 0.5 dan test S1 membandingkan isi tabel cloud dengan Edge.
- **Migrasi `uuid` di produksi** pada tabel besar. Mitigasi: kolom nullable, backfill bertahap, lalu baru dibuat unik. Deploy tidak boleh mengunci tabel lama.
- **Jam PC Edge melenceng** membuat HMAC ditolak dan urutan "terakhir menang" keliru. Mitigasi: installer menyalakan sinkronisasi waktu Windows; urutan memakai `sync_version`, bukan jam.
- **PC Edge rusak atau hilang** sebelum data terkirim. Mitigasi: dump harian lokal, peringatan bila data pending lebih dari 1 jam saat online, dan BitLocker.
- **Pekerjaan paralel dengan Domi** di area yang sama. Mitigasi: langkah 0.1.

## 8. Perlu keputusan

1. **HTTPS di LAN.** PRD mewajibkan HTTPS di produksi, tetapi sertifikat untuk alamat lokal sulit bagi orang awam (CA sendiri harus dipasang di setiap perangkat; domain publik yang mengarah ke IP lokal butuh DNS internet). Rekomendasi: HTTP di LAN tertutup (Wi-Fi WPA2, tanpa akses tamu) untuk pilot, dan HTTPS lokal diputuskan setelah pilot.
2. **Cakupan riwayat medis di Edge (3.2).** *Diputuskan 22 Des 2026: seluruh riwayat semua pasien klinik disalin ke setiap PC cabang.* Catatan awal: Rekomendasi: seluruh riwayat pasien yang punya jadwal di cabang ini dalam 14 hari ke depan, ditambah semua pasien yang pernah berkunjung ke cabang ini. Opsi lain: seluruh riwayat semua pasien klinik (lebih lengkap, tetapi lebih banyak data medis berada di PC lokal).
3. **Komponen installer.** Rekomendasi: PHP + MariaDB portabel + Caddy, dijalankan sebagai layanan Windows. Ini menambah paket pihak ketiga ke distribusi Edge, jadi perlu persetujuan sesuai aturan dependensi proyek.

## 9. Tidak dikerjakan

- PWA atau mode offline di browser tanpa PC Edge.
- Aplikasi mobile (Flutter).
- Edge untuk owner atau pasien. Mereka tetap memakai cloud.
- Pembayaran non-tunai, notifikasi WA/email, dan AI scribe saat offline.
- Edit konfigurasi (layanan, harga, staf, jadwal) dari Edge.
