# Checklist aksesibilitas — Fase 1

Tanggal 15 Desember 2026, branch `a11y/fase-1`. Screenshot dan hasil mentah ada di `before/` dan `after/`, memakai data demo.

| Kriteria | Hasil | Bukti |
| --- | --- | --- |
| Kontras teks minimal 4,5:1 (teks besar 3:1) | Lulus pada 13 tampilan | `after/form-contrast.json` kosong; pemeriksa dibuktikan menangkap contoh 2,67:1 |
| Batas input minimal 3:1 | 1,28:1 → 3,40:1 | `clinic-control` (`#7D8F8B`) |
| Error terhubung ke field | Lulus: layanan, booking publik, login | `tests/form-feedback-browser.mjs`, `FormAccessibilityTest` |
| Fokus pindah ke ringkasan error | Lulus | `tests/form-feedback-browser.mjs` |
| Pesan dan tanggal berbahasa Indonesia | Lulus | `FormAccessibilityTest`, screenshot `after/` |
| Klik ganda hanya mengirim sekali | Lulus; `confirm()` batal, cetak tab baru, dan form GET tidak terkunci; pulih setelah Back | `tests/form-feedback-browser.mjs` (event sintetis) |
| Pilih dokter dengan keyboard | Lulus: panah, Enter, Escape, Tab | `tests/form-feedback-browser.mjs` (event keyboard Chrome) |
| Skip link dan fokus terlihat di booking publik | Lulus untuk 5 langkah Tab pertama | `tests/form-feedback-browser.mjs` |
| Judul tab berbeda tanpa nama pasien | Lulus | `FormAccessibilityTest` |
| Tidak ada overflow 375–2560 px | Lulus: 1.512 pemeriksaan, 0 gagal | `after/presentation-results.json` |

Tampilan yang diperiksa kontrasnya: RME, rekam medis, dashboard dokter/admin/resepsionis/pasien, form layanan dengan error, antrean, daftar booking staf, pasien baru, booking pasien, booking publik, dan layar antrean. Teks di atas gradien/gambar, placeholder, dan kontrol nonaktif tidak diukur.

Zoom 200/400% dan alur lengkap dengan keyboard diuji di Fase 2; lihat [REPORT.md](REPORT.md). **Pembaca layar belum diuji.**

## Menjalankan ulang

```powershell
$env:CLINICOS_BROWSER_TEST='1'; $env:CLINICOS_FORM_BROWSER_TEST='1'; node --test tests/browser-partial-workflows.test.mjs
```
