# Laporan usability, aksesibilitas, dan responsivitas — Fase 2 dan 3

Tanggal 15 Desember 2026, branch `a11y/fase-1`, data demo, Chrome headless di Windows. Acuan: WCAG 2.2 AA. Hasil Fase 1 ada di [CHECKLIST.md](CHECKLIST.md).

## Ringkasan

- 12 temuan: 5 Tinggi, 4 Sedang, 3 Rendah. Semua temuan Tinggi dan Sedang sudah diperbaiki; 3 temuan Rendah ditunda.
- axe-core pada 132 kombinasi role/halaman: 6 jenis pelanggaran menjadi 0.
- 5 alur inti selesai dengan keyboard saja.
- **Pembaca layar (NVDA) belum diuji.** Jangan anggap fase ini sebagai bukti bahwa aplikasi nyaman dipakai dengan pembaca layar.

## Temuan

| ID | Halaman | Masalah dan dampak | WCAG | Prioritas | Status dan perbaikan |
| --- | --- | --- | --- | --- | --- |
| F2-01 | Status booking, daftar booking pasien, resep, kontrol, tutup kas, pembayaran | Status tampil sebagai kode atau bahasa Inggris (`BOOKED`, `SUPERSEDED`, `Pending`). Pasien bisa salah paham. | 3.1.5* | Tinggi | Diperbaiki: satu sumber label, `App\StatusLabel` |
| F2-02 | RME | Catatan dokter, pemeriksaan fisik, dan foto tertutup bilah aksi saat mendapat fokus. Dokter mengetik tanpa melihat field. | 2.4.11 | Tinggi | Diperbaiki: `scroll-padding` di `app.css` |
| F2-03 | Antrean resepsionis | Setelah check-in atau panggil, fokus hilang ke awal halaman. Pengguna keyboard harus menekan Tab dari awal untuk tiap pasien. | 2.4.3 | Tinggi | Diperbaiki: fokus tetap di kartu pasien (`realtime.js`) |
| F2-04 | Halaman publik klinik | Teks layanan, jadwal, dan label 2,4–4,5:1, sebagian hanya 9–10 px. | 1.4.3 | Tinggi | Diperbaiki: warna digelapkan, teks minimal 11 px |
| F2-05 | Login staf dan landing | "OS" pada logo 2,75:1; label ilustrasi 4,2:1. | 1.4.3 | Tinggi | Diperbaiki |
| F2-06 | Status antrean pasien | Pasien yang sudah dipanggil melihat "Perkiraan 0–0 menit" dan "Keyakinan rendah" merah, tanpa arahan. | – | Sedang | Diperbaiki: "Giliran Anda. Silakan menuju ruang pemeriksaan." |
| F2-07 | Daftar dengan navigasi halaman | Tombol nonaktif memakai `aria-label` pada elemen tanpa peran. | 4.1.2 | Sedang | Diperbaiki: view pagination proyek |
| F2-08 | Registrasi, reset sandi, verifikasi | Judul halaman bukan `h1`; bilah atas mobile di luar landmark. | praktik baik | Sedang | Diperbaiki |
| F2-09 | Daftar tenant, paket | Kolom aksi tanpa nama; beberapa tabel bernama sama. | praktik baik | Sedang | Diperbaiki |
| F2-10 | RME, tagihan, pembayaran | Istilah Inggris tersisa: "Modification", "finalized", "Write-off". | – | Rendah | Ditunda: istilah klinis dan keuangan perlu dipilih oleh pemilik produk |
| F2-11 | `package-lock.json` | `npm audit` melaporkan 1 kerentanan tinggi di `ws`. Bukan temuan aksesibilitas. | – | Rendah | Ditunda: perbarui terpisah agar perubahan dependency bisa diuji sendiri |
| F2-12 | Halaman publik klinik (desktop) | Pita abu-abu setinggi 24 px di atas header. Sudah ada sebelum Fase 1. | – | Rendah | Diperbaiki di Fase 3: karakter BOM di `partials/ga4.blade.php` |

\* 3.1.5 adalah tingkat AAA; dicantumkan sebagai rujukan, bukan syarat AA.

## Alur keyboard

Semua langkah memakai event tombol Chrome, tanpa mouse. Setiap perhentian Tab diperiksa: fokus terlihat dan tidak tertutup.

| Alur | Hasil | Tab |
| --- | --- | --- |
| Login pasien dan staf | Selesai | 2 |
| Pasien booking → status → batal | Selesai | 26 |
| Resepsionis daftar pasien → check-in → panggil | Selesai | 96 |
| Dokter isi RME → finalisasi (termasuk Escape dari dialog) | Selesai | 79 |
| Kasir catat uang muka tunai | Selesai | 39 |

Jumlah Tab alur 3 dan 4 termasuk uji mundur dengan Shift+Tab. Uji dibuka langsung di halaman kerja, jadi menu samping hanya dilewati pada alur 3–5. Alur 5 mencatat uang muka; pelunasan tagihan final tidak dijalankan.

## Pemeriksaan lain

| Pemeriksaan | Hasil |
| --- | --- |
| Zoom 200% dan 400% | Disimulasikan dengan lebar 640 dan 320 px. Tidak ada overflow setelah perbaikan. Pada layar sangat pendek, bilah sticky dilepas agar tidak menutupi isi. |
| Isian setelah error | Diperiksa di kode: semua form biasa mengisi ulang data; form lain mengirim tanpa memuat ulang halaman. |
| Realtime terputus | Status tertulis sebagai teks; dicakup `PublicQueueComponentsTest`. |

Hasil mentah ada di `phase-2/`: `axe-before.json`, `axe-after.json`, `keyboard-flows.json`, dan `zoom-results.json`. Sapuan tampilan penuh (375–2560 px, termasuk data panjang) juga lulus: 1.512 pemeriksaan, 0 gagal.

## Belum diuji

- Pembaca layar (NVDA) untuk alur 1 dan 2
- Zoom bawaan browser, Safari, Firefox, dan ponsel sungguhan
- Kontras teks di atas foto atau gradien, yang tidak bisa dinilai axe

## Fase 3 — Responsivitas Staff dan Patient Web

Diperiksa pada 320, 360, 768 px dan landscape 812×375, lalu sapuan penuh sampai 2560 px. Screenshot dan ringkasan ada di `phase-3/before/` dan `phase-3/after/`.

| ID | Masalah | Perbaikan |
| --- | --- | --- |
| F3-01 | Daftar booking di 360 px hanya menampilkan tanggal dan nomor antrean; nama, status, dan aksi harus digeser. Lima daftar lain serupa. | Enam daftar harian menjadi kartu berlabel di bawah 640 px |
| F3-02 | Tombol header menempel ke garis bawah, "+ Booking" pecah dua baris | Jarak vertikal tetap; tombol tidak pecah |
| F3-03 | Header, tab, dan bilah aksi RME menutup sebagian besar layar ponsel | Header biasa tidak lagi sticky di ponsel. Di RME, identitas pasien dan alergi tetap sticky, tab ikut tergulir, bilah aksi dipadatkan |
| F3-04 | Sekitar 45 jenis kontrol di bawah 44 px | Tidak ada lagi yang di bawah 44 px pada halaman dan tab yang diperiksa |
| F3-05 | Tombol gigi di odontogram hanya 33 px di layar 320 px dan nama kondisi terpotong | Jarak dipadatkan di ponsel; nama kondisi boleh dua baris |
| F3-06 | Status dan riwayat di Kelanjutan pelayanan serta Kontrol masih berupa kode (`IN_PROGRESS`, `handoff.accept`). Terlewat di Fase 2. | Label Indonesia lewat `StatusLabel`; sapuan kini gagal bila menemukan kode status |

**Desktop (1440 px):** 112 dari 120 tampilan berubah kurang dari 1%. Dua halaman publik naik 24 px karena F2-12. Enam sisanya hanya beda posisi gulir akibat urutan uji; tanpa langkah landscape selisihnya paling besar 0,2%. Lebar 1024 px diperiksa otomatis, tanpa perbandingan gambar.

**Hasil akhir:** sapuan ponsel dan tablet 552 pemeriksaan tanpa kegagalan, 5 alur keyboard dan uji form lulus. Sapuan penuh 2.376 pemeriksaan pada 138 kombinasi role/halaman tanpa kegagalan. Uji RME lulus. Test PHP: 590 test, 564 lulus, 26 dilewati, 0 gagal. Test JavaScript: 43 lulus, 2 dilewati. axe menemukan satu masalah di odontogram, yaitu nama tombol gigi berbeda dari teks yang terlihat (WCAG 2.5.3). Setelah diperbaiki, axe 0 pelanggaran; uji RME dan test komponen odontogram diulang dan lulus.

**Setelah digabung dengan cabang klinik, kasir, dan invoice (16 Des 2026):** sapuan penuh 2.376, sapuan ponsel dan tablet 552, dan axe 414 pemeriksaan tanpa kegagalan. Form, RME, dan 5 alur keyboard lulus. Test PHP: 635 test, 609 lulus, 26 dilewati, 0 gagal (perlu `memory_limit` di atas 128 MB).

Belum diuji: ponsel sungguhan, Safari, Firefox, dan keyboard layar.

## Menjalankan ulang

Sapuan ponsel dan tablet:

```powershell
$env:CLINICOS_BROWSER_TEST='1'; $env:CLINICOS_PRESENTATION_SWEEP='1'; $env:CLINICOS_MOBILE_SWEEP='1'; node --test tests/browser-partial-workflows.test.mjs
```

Alur keyboard dan axe:

```powershell
$env:CLINICOS_BROWSER_TEST='1'; $env:CLINICOS_KEYBOARD_BROWSER_TEST='1'; node --test tests/browser-partial-workflows.test.mjs
```

```powershell
$env:CLINICOS_BROWSER_TEST='1'; $env:CLINICOS_PRESENTATION_SWEEP='1'; $env:CLINICOS_AXE_SWEEP='1'; node --test tests/browser-partial-workflows.test.mjs
```

Jalankan masing-masing di terminal baru, karena variabelnya saling memengaruhi.
