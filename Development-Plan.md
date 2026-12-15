# ClinicOS — Plan Sprint: Aksesibilitas, Review Final, dan Responsivitas

- Tanggal: 15 Desember 2026
- Status: **Fase 1, 2, dan 3 selesai di branch `a11y/fase-1-3` (16 Des 2026), belum di-merge.** Bukti: `qa-audit/release-a11y/CHECKLIST.md` dan `REPORT.md`. Sisa: uji pembaca layar (NVDA) dan ponsel sungguhan belum dilakukan.
- Pelaksana: satu orang. Tidak ada langkah yang menunggu orang lain; review Vioni, hasil audit desain, dan acceptance BA diganti checklist + bukti yang bisa diperiksa ulang (bagian 6).
- Rencana sebelumnya (komponen Owner Report & Receipt) tersimpan di riwayat git file ini.

## 1. Tujuan dan urutan

| Fase | Tugas sprint | Hasil |
| --- | --- | --- |
| 1 | Implementasi aksesibilitas komponen Blade | Fokus, kontras, label/error, dan loading/disabled beres di komponen inti |
| 2 | Usability & accessibility review final | Laporan audit semua halaman; temuan prioritas tinggi sudah diperbaiki |
| 3 | Perbaikan responsivitas Staff & Patient Web | Alur utama nyaman di smartphone/tablet, desktop tidak berubah |

Urutannya 1 → 2 → 3. Temuan layout dari Fase 2 masuk ke Fase 3. Setelah Fase 3, pemeriksaan otomatis Fase 2 dijalankan ulang.

**Acuan:** WCAG 2.2 level AA. Kontras teks minimal 4,5:1 (teks besar 3:1), batas kontrol 3:1. Target sentuh proyek 44 px (`min-h-11`, sudah jadi pola); batas minimum WCAG 24 px.

## 2. Kondisi saat ini (dicek 15 Des 2026)

### Sudah baik, tidak dikerjakan ulang

- Semua field yang terlihat punya label, `aria-label`, atau label pembungkus (pemindaian statis).
- Tombol `clinic-button`, drawer navigasi, dan modal sudah punya ring fokus, focus trap, dan Escape.
- Layout staf punya skip link; `prefers-reduced-motion` sudah ditangani.
- **Tidak ada overflow horizontal pada 375–2560 px.** Sweep browser yang sudah ada dijalankan hari ini: 132 kombinasi role/halaman, 1.512 pemeriksaan, 0 kegagalan, termasuk data dengan nama sangat panjang.

### Temuan

| ID | Temuan | Bukti | Prioritas | Fase |
| --- | --- | --- | --- | --- |
| A1 | Error tidak terhubung ke field. `aria-invalid` hanya ada di field RME; `x-input-error` di form lain tidak punya `id`, jadi pembaca layar tidak tahu field mana yang salah. | `components/input-error.blade.php`, 20+ view | Tinggi | 1 |
| A2 | Sebagian form tidak menampilkan error di dekat field, hanya ringkasan di atas. Ringkasan di booking publik tidak punya `role="alert"`. | `public/booking.blade.php`, sebagian field `receptionist/patients/form.blade.php`, form janji temu | Tinggi | 1 |
| A3 | Pesan validasi bawaan Laravel dan nama bulan/hari berbahasa Inggris di UI Indonesia ("15 December 2026"). `<html lang="en">` pada layout staf dan auth. | `APP_LOCALE=en`, tidak ada folder `lang/`, hanya 1 dari 27 FormRequest punya `messages()` | Tinggi | 1 |
| A4 | Teks `slate-400` di atas putih hanya 2,67:1. | ±25 view: label kartu, detail booking | Tinggi | 1 |
| A5 | `slate-500` di atas `slate-50`/`slate-100` 4,32/4,11:1. | Header tabel, teks bantuan | Tinggi | 1 |
| A6 | Badge "Dipanggil" 4,20:1; badge aksen 3,93:1. | `status-badge.blade.php`, `.clinic-badge-accent` | Tinggi | 1 |
| A7 | Batas input 1,28:1, nyaris tidak terlihat. | `.clinic-input` | Sedang | 1 |
| A8 | 61 dari 90 tag form POST tidak punya penanda submit pada form-nya, sehingga berisiko klik ganda tanpa umpan balik. Form auth Livewire juga tanpa status loading. | Tagihan, kontrol, resep, tugas pelayanan, subscription | Tinggi | 1 |
| A9 | Halaman publik tanpa skip link. Tombol "Keluar", link profil, dan beberapa link teks belum punya gaya fokus proyek. | `public-layout.blade.php`, `layout/navigation.blade.php` | Sedang | 1 |
| A10 | Semua halaman staf dan auth berjudul tab "ClinicOS". | `layouts/app.blade.php`, `layouts/guest.blade.php` | Sedang | 1 |
| A11 | Pilihan dokter/layanan (`search-select`) hanya mendukung panah bawah ke opsi pertama; tanpa role combobox/listbox atau status terpilih. Dipakai di alur booking. | `receptionist/search-select.blade.php` | Tinggi | 1 |
| U1 | Pasien melihat status mentah "BOOKED" di halaman status booking. Pola yang sama ada di 2 view lain. | `public/booking-status.blade.php`, `patient/appointments/index.blade.php`, `clinical-documents/for-visit.blade.php` | Tinggi | 2 |
| U2 | Estimasi tampil "Perkiraan 0–0 menit" dengan "Keyakinan rendah" merah untuk pasien yang sudah dipanggil. | Layar antrean publik | Sedang | 2 |
| R1 | Tabel di 375 px hanya menampilkan ±2 kolom. Nama pasien, status, dan aksi baru terlihat setelah digeser. | Daftar booking resepsionis | Tinggi | 3 |
| R2 | Header halaman di mobile rapat: tombol menempel ke garis bawah, "+ Booking" pecah dua baris. | Dashboard resepsionis, antrean, booking | Sedang | 3 |
| R3 | Header sticky + top bar memakan ±168 px. Pada ponsel landscape (tinggi ±375 px) itu hampir separuh layar. | `layouts/app.blade.php` | Sedang | 3 |
| R4 | Lebar 320/360 px, landscape, dan ukuran target sentuh belum pernah diuji. Tombol kondisi gigi (`py-2 text-xs`) di bawah 44 px. | `tests/workspace-presentation.mjs`, `dental-chart.blade.php` | Sedang | 3 |

Daftar ini titik awal. Audit Fase 2 bisa menambah temuan, dan temuan baru dicatat di laporan.

## 3. Fase 1 — Aksesibilitas komponen Blade

Prinsip: perbaiki di token, CSS, dan komponen bersama dulu, baru view yang masih tersisa.

| No | Langkah | Berkas utama | Selesai bila |
| --- | --- | --- | --- |
| 1.0 | Simpan bukti "before": screenshot halaman inti + hasil sweep | `qa-audit/release-a11y/before/` | Bukti tersimpan sebelum ada perubahan |
| 1.1 | Kontras. `slate-500` → `#5B6E6B` (5,40 di putih; 4,83 di `slate-100`). Teks `slate-400` di latar terang → `slate-500`. Badge "Dipanggil" → `clinic-600` (5,58), badge aksen → `#8A5427` (5,73). Batas input → `#7D8F8B` (3,40). Hapus `$statusStyles` yang tidak dipakai di halaman antrean. | `tailwind.config.js`, `app.css`, `status-badge`, view terkait | A4–A7 hilang; teks di latar gelap dicek terpisah karena token ikut berubah |
| 1.2 | Error form. **Berubah dari rencana awal (directive per field):** ringkasan error membawa pesan per field, lalu satu skrip menghubungkannya ke field form yang dikirim (`aria-invalid`, `aria-describedby`, pesan bila belum ada). Alasannya, beberapa halaman punya sampai 9 form dengan field `reason` yang sama. Form Livewire dihubungkan di server lewat `x-text-input`. | `resources/js/form-feedback.js`, `validation-errors`, `text-input`, `input-error` | Field salah punya pesan di dekatnya dan terhubung |
| 1.3 | Fokus pindah ke ringkasan error setelah submit gagal | `validation-errors.blade.php` | Pengguna keyboard langsung berada di ringkasan error |
| 1.4 | Bahasa. Buat `lang/id/validation.php` (+ `auth`, `passwords`, `pagination`) termasuk nama atribut; default locale `id`. | `lang/id/`, `config/app.php`, `.env.example` | Pesan error dan tanggal berbahasa Indonesia; `<html lang="id">` |
| 1.5 | Loading/disabled. Satu handler `submit` global: kunci tombol dan set `aria-busy`. Dilewati bila event sudah dibatalkan (termasuk antrean, RME, dan cek duplikat yang punya penanganan sendiri) atau form `target="_blank"`. Tombol pulih saat kembali lewat tombol Back. Form Livewire memakai `wire:loading`. | `resources/js/form-feedback.js`, view auth/profil | Klik ganda hanya mengirim satu request; `confirm()` yang dibatalkan tidak mengunci tombol |
| 1.6 | Fokus dan struktur. Skip link di layout publik, gaya `:focus-visible` dasar untuk semua link/tombol, judul tab per halaman. | `app.css`, ketiga layout | A9–A10 hilang |
| 1.7 | `search-select` mengikuti pola combobox: panah atas/bawah, Enter, Escape, `aria-expanded`, `aria-selected`; fokus berpindah ke opsi | `receptionist/search-select.blade.php` | Booking selesai dari awal sampai akhir dengan keyboard saja |
| 1.8 | Test + bukti "after" + checklist | `tests/Feature/FormAccessibilityTest.php`, `qa-audit/release-a11y/` | Lihat bagian 6 |

**Acceptance:** aksi utama bisa diakses keyboard, error field terbaca jelas, fokus terlihat, checklist terisi dengan bukti.

## 4. Fase 2 — Usability & accessibility review final

| No | Langkah | Selesai bila |
| --- | --- | --- |
| 2.1 | Tambah pemeriksaan a11y ke sweep browser yang sudah ada (`tests/workspace-presentation.mjs`): `axe-core` di setiap halaman dan role, hasil ke JSON. Harness, data demo, dan login per role dipakai ulang. | Semua halaman yang disapu punya hasil axe |
| 2.2 | Uji keyboard untuk 5 alur: (1) login; (2) pasien booking → status → batal; (3) resepsionis daftar pasien → check-in → panggil; (4) dokter periksa → finalisasi; (5) kasir catat pembayaran. Catat urutan fokus, jebakan fokus, dan fokus yang tertutup header sticky. | Tiap alur lulus, atau punya temuan bernomor |
| 2.3 | Uji error form: kirim data kosong/salah di tiap form inti | Pesan jelas, data yang sudah diketik tidak hilang |
| 2.4 | Uji kejelasan status layanan: antrean, booking, tagihan, subscription, realtime terputus. Perbaiki U1 dan U2. | Tidak ada enum mentah; status tidak dibedakan oleh warna saja |
| 2.5 | Uji zoom 200% dan 400%, serta pembaca layar (NVDA) untuk alur 1 dan 2 | Hasil dicatat; yang tidak diuji ditulis "belum diuji" |
| 2.6 | Tulis laporan: ID, halaman, langkah, dampak, kriteria WCAG, prioritas, perbaikan, bukti. Perbarui `DESIGN.md` dengan token dan aturan state baru (corrected design spec). | `qa-audit/release-a11y/REPORT.md` |
| 2.7 | Perbaiki semua temuan Tinggi, lalu uji ulang. Temuan layout dipindah ke Fase 3; temuan Sedang/Rendah boleh ditunda dengan alasan. | 0 temuan Tinggi terbuka, selain yang dipindah ke Fase 3 |

**Prioritas.** Tinggi: alur inti terhenti, informasi salah dipahami, atau melanggar WCAG A/AA di alur inti. Sedang: ada jalan lain tetapi menyulitkan. Rendah: kosmetik.

**Acceptance:** setiap masalah prioritas tinggi punya perbaikan dan bukti uji ulang.

## 5. Fase 3 — Responsivitas Staff dan Patient Web

Viewport: 320, 360, 375, 768, 1024, 1440 px, ditambah landscape 812×375. Overflow pada 375 px ke atas sudah bersih, jadi fokusnya kemudahan pakai dan ukuran yang belum diuji.

| No | Langkah | Berkas utama | Selesai bila |
| --- | --- | --- | --- |
| 3.1 | Tambah 320, 360, dan landscape ke sweep, plus cek target sentuh: gagal di bawah 24 px, dilaporkan di bawah 44 px. Simpan hasil "before". | `tests/workspace-presentation.mjs` | Baseline baru tersimpan |
| 3.2 | Tabel jadi kartu bertumpuk di bawah 640 px lewat CSS + `data-label` pada `<td>`, tanpa markup ganda. Untuk daftar harian: booking, pasien, rekam medis, staf, layanan, jadwal. Tabel keuangan, audit, dan report tetap digeser karena perlu dibandingkan per kolom. | `app.css` (`.clinic-table`), 6 view index | Nama, status, dan aksi terlihat di 360 px tanpa geser; semantik tabel tetap terbaca |
| 3.3 | Header halaman: jarak vertikal, tombol tidak pecah baris, dan tidak sticky pada layar pendek | `layouts/app.blade.php`, header view terkait | R2–R3 hilang; offset tab RME (`--rme-sticky-top`) tetap benar |
| 3.4 | Target sentuh: kondisi gigi, link aksi di tabel dan kartu, checkbox, tombol hapus pilihan | `dental-chart`, `search-select`, view terkait | Aksi utama ≥ 44 px |
| 3.5 | Periksa manual halaman padat di 360 dan 768 px: RME, odontogram, detail tagihan, tugas pelayanan, booking pasien, antrean publik | View terkait | Aksi utama terjangkau, tidak tertutup elemen sticky |
| 3.6 | Regresi desktop: bandingkan screenshot 1024 dan 1440 px before-after | `qa-audit/release-a11y/` | Perubahan hanya yang disengaja (warna, fokus) |
| 3.7 | Jalankan ulang sweep penuh + axe | — | 0 kegagalan |

**Acceptance:** tidak ada overflow horizontal kritis, tombol utama bisa dipakai di smartphone/tablet, desktop tidak rusak.

## 6. Verifikasi dan bukti

Setiap fase dikerjakan di branch sendiri (`a11y/fase-1`, `a11y/fase-2`, `responsive/fase-3`) dengan satu PR. **Push ke `main` memicu deploy**, jadi merge hanya setelah checklist fase itu lengkap.

Checklist pengganti review orang lain, dikerjakan per PR:

- [ ] Test terkait lulus, lalu seluruh test suite lulus sebelum merge
- [ ] `vendor/bin/pint --dirty --format agent` dan `npm run build`
- [ ] Sweep browser lulus (baseline hari ini ±9 menit)
- [ ] Alur inti dicoba dengan keyboard saja
- [ ] Diff dibaca ulang dari awal, terpisah dari sesi coding
- [ ] Screenshot before-after dan hasil test ditautkan di PR dan kolom "Bukti"

Perintah sweep:

```powershell
$env:CLINICOS_BROWSER_TEST='1'; $env:CLINICOS_PRESENTATION_SWEEP='1'; node --test tests/browser-partial-workflows.test.mjs
```

Test PHP yang ditambah hanya untuk perilaku: error terhubung ke field, pesan validasi berbahasa Indonesia, dan status booking tidak menampilkan enum. Perubahan warna dan layout diperiksa lewat sweep. Handler submit global diuji di browser: klik ganda, `confirm()` dibatalkan, form cetak tab baru, dan tombol Back.

## 7. Risiko

- **Form klinis dan keuangan.** Handler submit global (1.5) menyentuh semua form. Autosave RME, cek duplikat pasien, dan aksi antrean punya penanganan submit sendiri dan harus tetap berjalan; karena itu ketiganya dikecualikan dan diuji khusus.
- **Locale produksi.** `.env` server bisa berisi `APP_LOCALE=en`, yang menimpa default baru. Nilainya perlu diubah di server saat merge Fase 1.
- **Token warna berdampak global.** `slate-500` juga dipakai di latar gelap (footer panel auth, saat ini 2,86:1). Pemakaian itu diganti ke warna terang.
- **Keterbatasan alat.** axe hanya menemukan sebagian masalah aksesibilitas. Karena itu uji keyboard dan pembaca layar tetap dikerjakan manual.

## 8. Perlu keputusan sebelum Fase 2

**`axe-core` sebagai devDependency baru.** Rekomendasi: ya. Hanya dipakai test, tidak ikut ke bundle produksi, dan lebih andal daripada menulis pemeriksa kontras/ARIA sendiri. Bila tidak disetujui, langkah 2.1 memakai pemeriksa sederhana buatan sendiri (kontras, nama kontrol, ID ganda) dengan cakupan lebih sempit.

## 9. Tidak dikerjakan

- Redesain visual, dark mode, atau komponen UI baru di luar kebutuhan di atas.
- Aplikasi mobile native atau PWA.
- Terjemahan multi-bahasa; hanya bahasa Indonesia.
- Perubahan aturan bisnis, perhitungan tagihan, atau alur antrean.
- Komponen yang tidak dipakai view mana pun (`dropdown`, `nav-link`, `responsive-nav-link`, `secondary-button`, `danger-button`) tidak diperbaiki; penghapusannya bisa dilakukan terpisah.
