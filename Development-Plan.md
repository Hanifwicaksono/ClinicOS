# ClinicOS — Plan Sprint: Komponen Presentasi Owner Report & Receipt

- Tanggal: 1 Desember 2026
- Status: **Langkah 1–7 selesai, 1 Des 2026; belum direview Vioni.** Langkah 6: dashboard admin memakai `filter-bar` (prop `title` baru), `kpi-card`, dan `empty-state`; 7 file test terkait dashboard lulus 75 test / 432 assertion, dan dashboard dicek di browser dengan akun demo lokal. `ReportComponentsTest`: 5 test / 29 assertion lulus. Preview dicek di browser pada lebar 1280 px dan 375 px (tanpa scroll horizontal; ganti cabang lewat filter berfungsi). Test "404 di luar local/testing" tidak dibuat karena route didaftarkan saat boot, sehingga environment tidak bisa diganti di dalam test; guard-nya memakai blok `if` yang sama dengan `previews.visit-summary`.
- Reviewer: Vioni
- Rencana sebelumnya (perbaikan add-on Odontogram, selesai 29 Nov 2026) tersimpan di riwayat git file ini.

## 1. Tujuan sprint

Membuat komponen Blade reusable untuk presentasi dashboard/report owner dan receipt: KPI card, filter periode/cabang, shell tabel dan grafik report, receipt yang bisa dicetak, dan empty state. Data masuk lewat props berisi data contoh.

**Acceptance criteria:**
1. Summary dan filter tanggal/cabang tampil di browser.
2. Komponen tidak mengubah nilai data dari props; nilai hanya diformat untuk tampilan.
3. Pada fixtures, report tidak menampilkan data cabang lain.
4. Kode direview oleh Vioni.

**Dependency:**
- Data API report: belum ada, jadi dipakai fixtures.
- Definisi KPI dari BA: belum ada, jadi label KPI di fixtures masih sementara.

## 2. Kondisi saat ini (cek kode 1 Des 2026)

| Kebutuhan | Kondisi | Lokasi |
| --- | --- | --- |
| KPI card | **Ada, tapi tidak reusable.** Ada 4 kartu inline dalam `@foreach`. | `resources/views/admin/dashboard.blade.php:71-86` |
| Filter periode | **Ada, tapi tidak reusable.** Form inline berisi `from`/`to`; validasinya di controller. | `resources/views/admin/dashboard.blade.php:61-70`, `app/Http/Controllers/Admin/DashboardController.php:31-40` |
| Filter cabang | **Belum ada.** Domain multi-cabang tidak ada (tidak ada model atau kolom branch; satu owner hanya punya satu klinik). | — |
| Tabel report | **Belum ada** sebagai komponen. Laporan klinik masih berupa daftar metrik `foreach` inline. | `resources/views/clinic-reports/show.blade.php:36` |
| Grafik report | **Belum ada.** Tidak ada library chart di `package.json`. | — |
| Receipt cetak | **Ada, tapi tidak reusable.** Halaman HTML utuh dari snapshot dokumen billing dan ikut menampilkan kuitansi pembayaran/deposit/refund. | `resources/views/patient-billing/print.blade.php` |
| Format rupiah | **Ada.** | `resources/views/components/billing/money.blade.php` |
| Empty state | **Ada, tapi berupa pola inline** yang diulang (border dashed, judul, deskripsi). | `clinic-reports/index.blade.php:5`, `admin/dashboard.blade.php:117` |
| Pola preview dengan data contoh | **Ada.** Route khusus `local`/`testing` + view `@php` berisi mock + test komponen. | `routes/web.php:65-68`, `resources/views/previews/visit-summary.blade.php`, `tests/Feature/VisitSummaryComponentTest.php` |

Kesimpulan: fitur ini **belum ada sebagai komponen reusable**. Sebagian markup sudah ada dan akan dipindahkan ke komponen, bukan ditulis ulang dari nol.

## 3. Rancangan

Semua komponen **hanya presentasi**: tidak ada query, tidak menghitung ulang, dan tidak mengurutkan atau memfilter data. Filter cabang dan periode diterapkan oleh pemanggil (saat ini fixtures; nanti controller atau API report).

| Komponen | Props | Asal markup |
| --- | --- | --- |
| `x-report.kpi-card` | `label`, `value`, `description?`, `href?` | Dipindahkan dari kartu dashboard |
| `x-report.filter-bar` | `from`, `to`, `timezone`, `branches?` (`[id => nama]`), `branch?` | Form periode dashboard + `<select>` cabang yang hanya tampil bila `branches` diisi |
| `x-report.table` | `columns` (`[key => label]`), `rows`, `money?` (kolom berisi minor rupiah) | Baru; nilai `*_minor` memakai `x-billing.money` |
| `x-report.chart-shell` | `title`, `items` (`[label, value]`), `max?` | Baru; bar horizontal dengan Tailwind/CSS, tanpa dependency chart. Nilai angka tetap tampil sebagai teks (aksesibel). |
| `x-report.empty-state` | `title`, `description?`, slot aksi | Dipindahkan dari pola dashed yang sudah ada |
| `x-billing.receipt` | `clinic`, `number`, `patient`, `amountMinor`, `method`, `occurredAt`, `timezone`, `kind` | Diambil dari bagian receipt di `patient-billing/print.blade.php` dengan bentuk data snapshot yang sama, supaya nanti halaman print bisa memakainya |

**Preview** (pola `previews.visit-summary`, hanya untuk `local`/`testing`):
- `previews/owner-report?branch=&from=&to=`: fixtures berisi 2 cabang. View preview memfilter baris per cabang dan periode, lalu mengirim hasilnya ke komponen.
- `previews/receipt`: satu receipt contoh dengan tombol cetak dan `@media print`.

**Tidak dikerjakan:**
- Domain atau migrasi multi-cabang.
- API report.
- Library chart.
- Ekspor dari preview.
- Mengubah perhitungan dashboard atau billing.

Filter cabang hanya tampil di preview sampai domain cabang tersedia. Halaman nyata tidak akan menampilkan pilihan cabang palsu.

## 4. Langkah

| No | Langkah | Berkas | Selesai bila |
| --- | --- | --- | --- |
| 1 | Membuat `kpi-card`, `filter-bar`, `empty-state` | `resources/views/components/report/*.blade.php` | Render dengan props contoh |
| 2 | Membuat `table` dan `chart-shell`, termasuk empty state saat `rows`/`items` kosong | `resources/views/components/report/*.blade.php` | Tabel dan bar tampil; data kosong menampilkan empty state |
| 3 | Membuat `x-billing.receipt` + CSS cetak | `resources/views/components/billing/receipt.blade.php` | Tampil rapi di layar dan saat print preview browser |
| 4 | Membuat preview + fixtures 2 cabang | `routes/web.php` (blok local/testing), `resources/views/previews/owner-report.blade.php`, `resources/views/previews/receipt.blade.php` | Ganti cabang dan periode di browser, ringkasan ikut berubah |
| 5 | Menulis test komponen | `tests/Feature/ReportComponentsTest.php` | Lulus: nilai props tampil persis; cabang A tidak memuat baris cabang B; empty state muncul; receipt menampilkan nominal; route preview 404 di luar `local`/`testing` |
| 6 | *(Opsional, perlu persetujuan)* Memakai `kpi-card`, `filter-bar`, dan `empty-state` di dashboard admin | `resources/views/admin/dashboard.blade.php` | `ManagementDashboardTest`, `DashboardAccessTest` tetap lulus |
| 7 | Pint, build, review | — | `vendor/bin/pint --dirty --format agent`, `npm run build`, PR untuk Vioni |

## 5. Verifikasi

- `php artisan test --compact tests/Feature/ReportComponentsTest.php`, ditambah test dashboard bila langkah 6 dikerjakan.
- Cek manual di browser: `/previews/owner-report` (ganti cabang dan periode, data kosong, mobile 375 px) dan `/previews/receipt` (print preview).
- Bukti untuk kolom "Hasil Pengerjaan": link PR, output test, dan screenshot preview.

## 6. Risiko dan keputusan terbuka

- **Definisi KPI dari BA belum ada.** Label di fixtures masih sementara, sehingga props komponen sengaja generik (`label`/`value`) agar tidak perlu diubah saat definisi KPI keluar.
- **Bentuk data API report belum ada.** Bila nanti berbeda dari `columns`/`rows`, penyesuaian dilakukan di pemanggil, bukan di komponen.
- **Multi-cabang belum ada di produk.** Acceptance criteria "tidak lintas cabang" saat ini hanya bisa dibuktikan pada fixtures. Isolasi cabang yang sebenarnya menjadi tanggung jawab query atau API ketika domain cabang dibuat.
- **Keputusan langkah 6.** Bila dashboard admin langsung memakai komponen baru, duplikasi markup hilang, tetapi diff menyentuh halaman produksi. Bila tidak, komponen baru belum dipakai di halaman nyata.
