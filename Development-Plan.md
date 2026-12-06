# ClinicOS — Plan Sprint: Wizard Onboarding Tenant, Cabang, dan Konfigurasi Layanan

- Tanggal: 4 Desember 2026
- Status: **Langkah 1–9 selesai, 4 Des 2026; belum di-commit, belum ada PR (atas permintaan), belum direview Vioni.** Langkah 8: semua poin §5 tercakup test; ditambah assertion bahwa form jadwal hanya menampilkan cabang aktif milik klinik sendiri. Langkah 9: Pint lulus untuk file yang diubah (Pint `--test` hanya menandai `app/Models/Scopes/ClinicScope.php`, file lama yang tidak disentuh), `npm run build` sukses, full suite 596 test (570 lulus, 26 skipped, 0 gagal). Browser (akun demo lokal): hub state selesai di 1280 px dan 375 px tanpa scroll horizontal; form jadwal `?from_setup=1` menampilkan pilihan cabang dan "Batal" ke hub; daftar cabang mobile memakai tabel geser yang sama. Stepper di form klinik/paket dan simpan lewat browser belum dicek visual karena akun demo sudah punya klinik dan langganannya read-only; keduanya tercakup test. Riwayat per langkah:
- **Langkah 1 selesai.** Migrasi dipisah: skema (`create_clinic_branches_table`) dan backfill data (`backfill_main_clinic_branches`, idempoten, tanpa DDL agar bisa diuji di dalam transaksi). Lokal: 5 klinik → 5 Cabang Utama, 0 jadwal tanpa cabang; rollback dan migrate ulang berjalan. `ClinicBranchTest` + `OwnerOnboardingTest`: 10 test / 84 assertion lulus. **Langkah 2 selesai:** `ClinicRegistrationService` membuat Cabang Utama di transaksi yang sama (berlaku untuk onboarding dan `admin.clinic.store`); `OwnerOnboardingTest` + `ClinicManagementTest` + `ClinicBranchTest`: 13 test / 99 assertion lulus. **Langkah 3 selesai:** CRUD `admin.branches` (tanpa delete) memakai permission `clinic.view`/`clinic.update` (tidak perlu permission baru di seeder), audit `branch.created`/`branch.updated`, menu "Cabang" di navigasi admin. Cabang tidak bisa dinonaktifkan bila masih dipakai jadwal aktif atau bila menjadi satu-satunya cabang aktif. `ClinicBranchManagementTest` 4 test lulus; `tests/Feature/Admin` + test onboarding/dashboard: 76 test / 450 assertion lulus. Browser: daftar dan form tampil; simpan pada klinik demo lokal tertahan 403 karena langganannya read-only (pembayaran DOKU pending). **Langkah 4 selesai:** `clinic_branch_id` wajib di request jadwal (cabang aktif milik klinik sendiri); cabang ikut dikunci bila sesi sudah punya booking/antrean; form jadwal punya `<select>` cabang (otomatis terpilih bila hanya satu); daftar jadwal menampilkan cabang; label sesi di `booking-fields` menambahkan nama cabang (`loadMissing` di komponen, jadi keempat pemanggil tercakup). `DoctorScheduleFactory` sekarang memberi jadwal "Cabang Utama" milik klinik dokternya. Full suite: 590 test (564 lulus, 26 skipped, 0 gagal). Halaman jadwal publik `public/clinic.blade.php` belum menampilkan cabang. **Langkah 5 selesai:** `App\Services\ClinicSetupProgress` menjadi satu sumber status langkah 4–7 (dipakai dashboard dan hub; urutan tombol aksi dashboard ikut urutan wizard). Komponen `x-onboarding.stepper` dipasang di form klinik (langkah 2), halaman paket tanpa langganan (langkah 3), dan hub `onboarding.setup` (langkah 4–8, dengan layar selesai dan link "Lewati"). Aktivasi Free/Trial sekarang redirect ke hub; checkout berbayar DOKU tidak diubah, owner masuk hub lewat link "Buka panduan setup" di dashboard. `OnboardingWizardTest` 3 test; full suite 593 test (567 lulus, 26 skipped, 0 gagal). Browser: teks hub (state selesai) benar; tampilan visual belum dicek karena `public/hot` lama mengarah ke Vite dev server yang tidak berjalan. **Langkah 6 selesai:** method `redirectToIndexOrSetup()` di base `Controller` dipakai `store()` cabang, layanan, staf, dan jadwal: owner dengan `from_setup=1` kembali ke hub, admin lain atau tanpa flag tetap ke index (nama route tetap, tidak ada URL bebas). Keempat form menyimpan `from_setup` lewat hidden input (bertahan saat error validasi lewat `old()`), dan tombol "Batal" kembali ke hub. Hanya `store()` yang diubah; `update()` tidak, karena hub menautkan ke halaman tambah. Full suite: 594 test (568 lulus, 26 skipped, 0 gagal). **Langkah 7 selesai:** ringkasan error ternyata sudah ada di `layouts/app.blade.php` (`x-validation-errors`, `role="alert"`) untuk semua halaman, jadi tidak dibuat komponen baru. Handler `respond` di `bootstrap/app.php`: POST/PUT/PATCH di route `onboarding.*` atau yang membawa `from_setup` dengan respons ≥500 (non-JSON) diubah menjadi redirect kembali + input lama (tanpa password) + error `save` (exception tetap di-report; 4xx dan validasi tidak tersentuh). `store()` cabang, layanan, dan jadwal kini dibungkus `DB::transaction` agar tidak ada data setengah tersimpan sebelum coba lagi. 2 test baru; full suite 596 test (570 lulus, 26 skipped, 0 gagal). Catatan: di lokal dengan `APP_DEBUG=true`, halaman debug untuk route wizard ikut diganti pesan recovery; detail error tetap ada di log.
- Pelaksana: Hanif (backend + UI, tanpa menunggu tim lain)
- Reviewer: Vioni
- Rencana sebelumnya (komponen presentasi owner report & receipt, selesai 1 Des 2026) tersimpan di riwayat git file ini.

## 1. Tujuan sprint

Membuat UX owner untuk mendaftarkan klinik, membuat cabang, mengatur layanan, staf, dan konfigurasi awal dalam bentuk wizard, lengkap dengan validasi serta state selesai dan gagal. Backend cabang ikut dikerjakan di sprint ini, jadi tidak lagi bergantung pada backend onboarding Dhomi.

**Acceptance criteria:**
1. Setiap langkah mudah dipahami: owner tahu posisinya ("Langkah X dari Y"), langkah berikutnya, dan field yang wajib diisi.
2. Bila penyimpanan gagal, layar menampilkan cara pemulihan: isian tidak hilang, pesan menjelaskan apa yang harus dilakukan, dan owner bisa langsung mencoba lagi.
3. Wizard tidak menampilkan atau menerima konfigurasi tenant lain, termasuk cabang tenant lain.
4. Kode direview oleh Vioni.

## 2. Kondisi saat ini (cek kode 4 Des 2026)

| Kebutuhan | Kondisi | Lokasi |
| --- | --- | --- |
| Daftar akun owner | **Ada.** Wajib setuju syarat dan verifikasi email. | `routes/auth.php:18`, `resources/views/livewire/pages/auth/register-clinic.blade.php` |
| Daftar klinik + konfigurasi awal | **Ada.** Profil, slug, logo, jam buka/tutup, timezone, dan prefix antrean disimpan dalam satu transaksi. | `app/Http/Controllers/Onboarding/ClinicController.php`, `app/Services/ClinicRegistrationService.php`, `app/Http/Requests/StoreClinicRequest.php:25-40`, `resources/views/admin/clinic/form.blade.php` |
| Pilih paket | **Ada.** | `app/Http/Controllers/Onboarding/PlanController.php`, `resources/views/onboarding/plans/index.blade.php` |
| Gate onboarding | **Ada.** | `app/Http/Middleware/EnsureOnboardingComplete.php`, `app/Models/User.php:106-116` |
| Layanan, staf, jadwal | **Ada sebagai CRUD admin biasa.** Urutan dependency datanya: layanan → staf dokter → jadwal. Validasi jadwal sudah menolak jadwal dokter yang bertumpuk. | `Admin/ServiceController`, `Admin/StaffController`, `Admin/DoctorScheduleController`, `app/Http/Requests/StoreDoctorScheduleRequest.php:34-73` |
| Checklist setup | **Ada, tetapi hanya di dashboard.** | `resources/views/admin/dashboard.blade.php:28-45`, `:76-92` |
| Cabang | **Belum ada.** Tidak ada model, tabel, atau kolom cabang. | — |
| Wizard / stepper | **Belum ada.** | — |
| Recovery saat error server | **Belum ada.** Error validasi sudah tampil per field dan input lama dipertahankan, tetapi error DB atau storage menghasilkan halaman 500. | — |
| Layar selesai onboarding | **Belum ada.** | — |
| Isolasi tenant | **Ada.** Request memvalidasi `exists` dengan `where('clinic_id', user->clinic_id)`, dan controller memfilter berdasarkan `clinic_id`. | contoh: `StoreDoctorScheduleRequest.php:36` |

Kesimpulan: **fitur belum ada sebagai wizard, dan cabang belum ada sama sekali.** Form yang sudah ada dipakai ulang, bukan ditulis ulang.

## 3. Rancangan

### 3.1 Domain cabang

Cabang adalah entitas di bawah satu `Clinic`. Satu tenant tetap satu klinik dan satu langganan. Dengan cara ini, billing, role, dan `ClinicScope` tidak perlu diubah.

- Tabel `clinic_branches`: `id`, `clinic_id` (FK, cascade), `name`, `address` (nullable), `phone` (nullable), `is_active`, timestamps, unique (`clinic_id`, `name`).
- `doctor_schedules.clinic_branch_id`: FK nullable, `restrictOnDelete`. Cabang praktik ditentukan dari jadwal. Appointment dan antrean sudah merujuk `doctor_schedule_id`, jadi cabangnya bisa diturunkan tanpa kolom baru.
- Migrasi backfill: setiap klinik yang ada mendapat satu cabang "Cabang Utama" (alamat dan telepon disalin dari klinik), dan semua jadwalnya diarahkan ke cabang itu. Setelah backfill, kolomnya tetap nullable supaya rollback aman; validasi request yang mewajibkan cabang.
- `ClinicRegistrationService::create` membuat "Cabang Utama" di transaksi yang sama, sehingga klinik baru selalu punya minimal satu cabang.
- CRUD `admin.branches` (index, create, store, edit, update; tanpa delete, nonaktifkan lewat `is_active`) dibuat dengan pola yang sama seperti `ServiceController`, termasuk policy dan audit log.
- Form jadwal mendapat `<select>` cabang aktif milik klinik. Validasinya `Rule::exists(ClinicBranch::class, 'id')->where('clinic_id', …)->where('is_active', true)`, mengikuti pola `doctor_id`.
- Nama cabang ditampilkan pada daftar jadwal dan pilihan jadwal booking (`components/booking-fields.blade.php`), supaya pasien tahu lokasi praktiknya.

### 3.2 Wizard

Urutan langkah mengikuti dependency data:

1. Akun owner (sudah ada)
2. Profil klinik dan konfigurasi awal (sudah ada)
3. Paket (sudah ada)
4. Cabang (Cabang Utama sudah terisi; owner bisa mengubahnya atau menambah cabang lain)
5. Layanan
6. Staf
7. Jadwal praktik (pilih cabang)
8. Selesai

Langkah 1–3 wajib dan dijaga middleware yang sudah ada. Langkah 4–7 boleh dilewati karena owner bisa melanjutkannya dari dashboard.

| Bagian | Isi |
| --- | --- |
| `x-onboarding.stepper` | Props `steps` (`[label, done]`) dan `current`. Menampilkan "Langkah X dari 8", status tiap langkah, dan `aria-current="step"`. Dipasang di form klinik (mode onboarding), halaman paket, dan hub. |
| Halaman `onboarding.setup` | Hub langkah 4–8: stepper, kartu langkah aktif dengan tombol tambah, tombol "Lewati, lanjutkan nanti", dan layar selesai saat semua langkah beres (CTA ke dashboard dan link booking publik klinik). |
| Status langkah | Array `$setupItems` dipindahkan dari `admin/dashboard.blade.php` ke `DashboardController` atau ke satu method yang dipanggil oleh dashboard dan hub, lalu item "Cabang" ditambahkan. |
| Kembali ke hub | Form cabang, layanan, staf, dan jadwal menerima hidden input `from_setup=1`. Setelah tersimpan, controller redirect ke `route('onboarding.setup')`. URL bebas tidak diterima (mencegah open redirect). |
| Redirect setelah paket aktif | Setelah paket gratis/trial aktif, owner diarahkan ke `onboarding.setup`. Alur checkout berbayar DOKU tidak diubah; owner diarahkan ke hub setelah pembayaran terkonfirmasi. |
| Error validasi | Ringkasan error inline di atas form klinik (`role="alert"`, tautan ke field). Form lain sudah pendek dan memakai `x-input-error`. |
| Recovery error server | Satu handler di `bootstrap/app.php` (`withExceptions`): untuk request POST/PUT di route `onboarding.*` atau yang membawa `from_setup`, exception selain validasi, otorisasi, dan HTTP di-`report()`, lalu redirect `back()->withInput()` dengan pesan "Data belum tersimpan. Isian Anda masih ada, silakan coba lagi." Logo tidak bisa dipertahankan browser, jadi pesannya meminta owner memilih ulang. Semua simpan sudah dibungkus transaksi, jadi tidak ada data parsial. |

**Isolasi tenant:** `clinic_id` selalu diambil dari user yang login, tidak pernah dari input. Semua id dari form (cabang, dokter, layanan) divalidasi dengan `exists … where clinic_id`. Route model binding cabang dicek lewat policy.

**Tidak dikerjakan:**
- Langganan, kuota, atau harga berbeda per cabang.
- Staf atau layanan khusus per cabang (keduanya tetap berlaku untuk seluruh klinik).
- Filter cabang di antrean, laporan, dan dashboard.
- Prefix antrean atau jam buka per cabang (tetap pakai `clinic_settings`).
- Hapus cabang (cukup nonaktifkan).
- Autosave draft wizard.

## 4. Langkah

| No | Langkah | Berkas | Selesai bila |
| --- | --- | --- | --- |
| 1 | Model, migrasi + backfill, dan factory cabang | `php artisan make:model ClinicBranch -mf`, migrasi kolom `doctor_schedules.clinic_branch_id` | `migrate` dan `migrate:rollback` berjalan; klinik lama punya Cabang Utama |
| 2 | Buat Cabang Utama saat registrasi | `app/Services/ClinicRegistrationService.php` | Klinik baru punya 1 cabang |
| 3 | CRUD cabang + policy + audit | `Admin/ClinicBranchController`, `Store/UpdateClinicBranchRequest`, `ClinicBranchPolicy`, `resources/views/admin/branches/*`, `routes/web.php`, navigasi | Owner bisa menambah, mengubah, dan menonaktifkan cabang |
| 4 | Cabang di jadwal dan booking | `Store/UpdateDoctorScheduleRequest`, `admin/schedules/form` + `index`, `components/booking-fields.blade.php` | Jadwal wajib memilih cabang aktif milik klinik; nama cabang tampil |
| 5 | Stepper + hub `onboarding.setup` + layar selesai | `resources/views/components/onboarding/stepper.blade.php`, `Onboarding/SetupController`, `resources/views/onboarding/setup.blade.php`, `admin/dashboard.blade.php`, `PlanController` | Alur dari paket sampai selesai berjalan di browser |
| 6 | `from_setup` di form cabang, layanan, staf, jadwal | 4 controller admin + view form | Setelah simpan dari wizard, owner kembali ke hub |
| 7 | Ringkasan error form klinik + handler recovery | `admin/clinic/form.blade.php`, `bootstrap/app.php` | Error simulasi menampilkan pesan recovery dengan isian utuh |
| 8 | Test | `tests/Feature/ClinicBranchTest.php`, `tests/Feature/OnboardingWizardTest.php`, update `OwnerOnboardingTest` dan test jadwal | Lihat §5 |
| 9 | Pint, build, review | — | `vendor/bin/pint --dirty --format agent`, `npm run build`, PR untuk Vioni |

## 5. Verifikasi

Test (`php artisan test --compact` untuk file baru, ditambah test onboarding, jadwal, booking, dan dashboard yang sudah ada):
- Registrasi klinik membuat tepat satu Cabang Utama; data invalid tetap tidak membuat klinik maupun cabang.
- **Owner klinik A tidak bisa melihat, mengedit, atau memakai cabang klinik B** (edit → 403/404, `clinic_branch_id` milik B di form jadwal → error validasi).
- Cabang nonaktif tidak bisa dipilih untuk jadwal baru.
- Hub menampilkan status langkah sesuai data klinik owner sendiri.
- `from_setup=1` mengarah ke hub; tanpa flag, redirect tetap ke index lama.
- Exception saat simpan di route wizard: redirect kembali dengan input dan pesan recovery, tanpa data parsial. Route di luar wizard tetap berperilaku seperti sebelumnya.
- Non-owner dan owner yang belum memilih paket tidak bisa membuka hub.
- Migrasi backfill: klinik dan jadwal yang sudah ada mendapat Cabang Utama.

Cek manual di browser: alur penuh dari daftar owner sampai layar selesai, termasuk tambah cabang kedua dan jadwal di cabang itu, pada desktop dan mobile 375 px, serta navigasi keyboard pada stepper.

Bukti untuk kolom "Hasil Pengerjaan": link PR, output test, dan screenshot setiap langkah, termasuk state error dan selesai.

## 6. Risiko dan keputusan

- **Keputusan: cabang di bawah satu klinik, bukan klinik terpisah.** Konsekuensinya, langganan, staf, layanan, dan nomor antrean berlaku untuk seluruh cabang. Bila nanti dibutuhkan antrean per cabang, kolom baru ditambahkan di `queues` dengan mengikuti `doctor_schedule_id`.
- **Migrasi menyentuh produksi.** Push ke `main` langsung menjalankan deploy dan `migrate --force`. Backfill harus idempoten dan diuji pada salinan data lokal sebelum merge.
- **Handler exception global** bisa menyembunyikan bug bila cakupannya terlalu luas. Mitigasi: hanya untuk route wizard, selalu `report()`, dan exception validasi, otorisasi, serta HTTP tetap ditangani seperti biasa.
- **Redirect setelah aktivasi paket berubah**, sehingga `OwnerOnboardingTest` perlu diperbarui.
- **Koordinasi Dhomi:** tidak lagi menjadi blocker, tetapi perlu diberi tahu bahwa domain cabang sudah dibuat di sprint ini, supaya tidak ada pekerjaan ganda.

---

# Lanjutan: Manajemen Cabang Fase 2

- Tanggal: 4 Desember 2026
- Status: **Fase 2 selesai, langkah 1–9 (5 Des 2026); belum di-commit. Full suite terakhir: 617 test (591 lulus, 26 skipped, 0 gagal).** Riwayat:
- **Langkah 1 selesai.**
  - Migrasi skema `add_phase_two_branch_columns`:
    - `clinic_branches.slug` (diisi dari nama, lalu dijadikan wajib dan unik per klinik), `opening_time`, `closing_time`;
    - pivot `clinic_branch_service` dan `clinic_branch_user` (cascade);
    - `clinic_report_exports.clinic_branch_id`.
  - Migrasi data `backfill_branch_staff_assignments` (idempoten, `insertOrIgnore`): dokter ditugaskan ke cabang jadwalnya (termasuk cabang nonaktif, supaya akses tidak berubah) atau ke cabang aktif pertama bila belum punya jadwal; resepsionis ditugaskan ke semua cabang aktif.
  - Model:
    - `ClinicBranch` membuat slug otomatis saat `creating` lewat `availableSlug()` (akhiran `-2`, `-3` bila bentrok), sehingga registrasi klinik, CRUD, dan factory tidak perlu diubah;
    - relasi `services()`/`users()` di `ClinicBranch`, `branches()` di `User` dan `Service`, `branch()` di `ClinicReportExport` (kolom ini ikut dikunci oleh guard immutability).
  - Backfill fase 1 diberi guard `Schema::hasColumn` untuk slug, supaya tetap bisa dijalankan ulang setelah migrasi ini.
  - Lokal: 7 cabang mendapat slug (`buhaji`, `cabang-utama`), 4 penugasan staf; rollback 2 langkah dan migrate ulang berjalan.
  - `ClinicBranchTest`: 3 test lulus.
- **Langkah 2 selesai.**
  - Route `admin.branches.destroy` dibuka; `ClinicBranchPolicy::delete` sama dengan `update` (klinik sendiri, `clinic.update`).
  - `ClinicBranchController::destroy` mengunci baris cabang klinik (`lockForUpdate`) di dalam transaksi, lalu menolak penghapusan dengan pesan (bukan 403) bila:
    - cabang pernah dipakai jadwal, aktif maupun nonaktif;
    - cabang dipakai laporan klinik;
    - cabang adalah satu-satunya cabang aktif.
  - Bila lolos, audit `branch.deleted` (berisi nama) dicatat, lalu cabang dihapus; pivot layanan/staf ikut terhapus lewat cascade.
  - Daftar cabang: tombol "Hapus" hanya tampil bila cabang belum punya jadwal dan bukan cabang aktif terakhir. Konfirmasi memakai `confirm()` seperti aksi batal antrean, bukan modal; nama cabang di-escape dengan `@js`.
  - `ClinicBranchManagementTest`: 7 test lulus (3 baru: hapus + cascade + audit, penolakan + tombol tersembunyi, klinik lain 403).
  - Penolakan karena laporan belum punya test sendiri.
- **Langkah 3 selesai.**
  - Form cabang mendapat dua tambahan:
    - **Alamat link booking (slug):** opsional, divalidasi huruf kecil/angka/tanda hubung dan unik per klinik. Bila kosong, cabang baru mendapat slug otomatis dari nama, sedangkan cabang yang diedit mempertahankan slug lama. Halaman edit menampilkan link `public.booking.create?cabang=`; filternya baru aktif di langkah 4.
    - **Jam buka/tutup:** opsional; keduanya diisi atau keduanya kosong.
  - Helper `ClinicBranch::hours()` mengembalikan jam cabang, atau jam klinik bila jam cabang kosong. `allowsSession()` dipakai di `StoreDoctorScheduleRequest` dengan pesan berisi rentang jam, dan di `BookingService::validateAppointmentDate`; jadwal lama tanpa cabang memakai jam klinik.
  - Mengubah jam cabang ditolak bila ada jadwal aktif yang keluar dari jam baru; pesan menyebutkan hari, jam, dan dokter dari jadwal yang bentrok.
  - Test baru:
    - `ClinicBranchManagementTest` +2 (slug, jam + bentrok);
    - `DoctorScheduleManagementTest` +1 (jam cabang dan fallback ke jam klinik);
    - `BookingTest` +1 (booking di luar jam cabang ditolak).
  - Test terkait lulus.
  - Belum ditangani: mengubah jam **klinik** tidak mengecek jadwal di cabang yang memakai jam klinik. Perilaku ini sama seperti sebelum fase 2.
- **Langkah 4 selesai.**
  - `PublicBookingController::create` menerima `?cabang={slug}` (divalidasi `string|max:80`). Slug cabang aktif milik klinik itu menyaring dokter dan sesi ke cabang tersebut. Slug yang tidak dikenal, nonaktif, atau milik klinik lain menghasilkan 404. Tanpa parameter, perilaku tetap sama.
  - Halaman booking menampilkan kotak cabang terpilih dengan link "Lihat semua cabang".
  - `public/clinic` menampilkan bagian "Cabang klinik" **hanya bila ada lebih dari satu cabang aktif**. Bagian ini memakai kartu dan daftar sesi yang sudah ada, berisi nama, jam buka, alamat, telepon, sesi per cabang (hari · dokter · jam), dan tombol booking ke `?cabang=`. Pada kartu dokter, setiap sesi diberi nama cabangnya.
  - `store` tidak diubah: cabang mengikuti sesi yang dipilih.
  - Test baru: `BookingTest` +1 (filter, 404 ×3), `PublicClinicTest` +1 (kartu, link, cabang nonaktif disembunyikan, bagian hilang bila hanya satu cabang); test terkait lulus.
  - Browser (klinik lokal `pakhaji`, 2 cabang): kartu tampil di desktop; di 375 px tidak ada scroll horizontal.
- **Langkah 5 selesai.**
  - **Form layanan:** muncul checkbox cabang bila klinik punya lebih dari satu cabang; cabang nonaktif tetap tampil dengan label "(nonaktif)" supaya penugasan lama tidak hilang saat disimpan. Tidak ada yang dicentang berarti layanan tersedia di semua cabang.
  - **Request dan controller:** `branch_ids.*` divalidasi `exists` cabang milik klinik sendiri. `ServiceController` melakukan `sync` di dalam transaksi, dan `branch_ids` ikut dicatat di metadata audit.
  - **Aturan ketersediaan:** `Service::isOfferedAt(?branchId)` dipakai di `BookingService::createBooking` dan `replacementPreview`, dengan pesan "Layanan tidak tersedia di cabang ini.". Satu tempat ini mencakup booking publik, booking resepsionis, kelanjutan kunjungan, dan reschedule. Layanan terkunci (kelanjutan `protected_service` dan penggantinya) dikecualikan.
  - **Form booking:** `booking-fields` dan `booking-form.js` menyaring pilihan layanan menurut cabang sesi yang dipilih.
  - **Test:**
    - `ServiceManagementTest` +1, `BookingTest` +1, `SchedulingRecoveryTest` +1 (preview dan replace);
    - `CareContinuityTest`: assertion baru bahwa layanan terkunci tetap bisa dibooking;
    - JS `partial-workflows.test.mjs` +1;
    - semua test terkait lulus.
- **Langkah 6 selesai.**
  - **Form staf:** bagian "Cabang tugas" (checkbox cabang aktif) muncul bila klinik punya lebih dari satu cabang aktif. Klinik dengan satu cabang aktif mengisi `branch_ids` otomatis di `prepareForValidation`, jadi form lama tetap berjalan.
  - **Validasi:** `branch_ids` wajib minimal satu ("Pilih minimal satu cabang tugas."), setiap id harus cabang **aktif** milik klinik sendiri. `UpdateStaffRequest` kini mewarisi `StoreStaffRequest`, dan menolak pencabutan cabang yang masih dipakai jadwal aktif dokter ("Dokter masih punya jadwal aktif di …").
  - **Service:** `StaffAccountService` melakukan `sync` cabang saat membuat dan mengubah staf. Bila penugasan berubah, audit `staff.branches_updated` (`from`/`to`) dicatat dan `AccessMutations::bump()` dipanggil, karena `change()` hanya bereaksi pada perubahan role/permission.
  - **Jadwal dokter:** `StoreDoctorScheduleRequest` menolak dokter yang belum ditugaskan di cabang tersebut. Cek hanya berlaku untuk pasangan dokter/cabang baru, jadi mengubah kuota sesi lama tidak tertahan.
  - **Factory:** state `ClinicFactory::withMainBranch()` untuk test yang membutuhkan klinik dengan Cabang Utama.
  - **Test:** `StaffManagementTest` +1 (dua cabang, cabang nonaktif/klinik lain/kosong ditolak, cabang berjadwal tidak bisa dicabut, audit + `realtime_auth_version` naik); `DoctorScheduleManagementTest` +1 dan fixture disesuaikan; `SubscriptionEnforcementTest` memakai `withMainBranch()`. 54 test terkait lulus.
  - Belum ditangani: seeder demo (`DemoOperationalSeeder`, `DoctorSeeder`) membuat dokter tanpa penugasan cabang, jadi reseed demo bisa membuat penjadwalan dokter demo tertolak. Pembatasan akses resepsionis per cabang (antrean, booking, realtime) dikerjakan di langkah 7.
- **Langkah 7 selesai.**
  - **Helper akses:** `User::branchIds()` mengembalikan daftar cabang tugas untuk resepsionis, atau `null` (semua cabang) untuk owner, admin, dokter, dan pasien. `worksAtBranchOf($queue|$appointment)` hanya memuat `schedule` bila user memang dibatasi cabang, jadi daftar milik admin tidak menambah query. Resepsionis tanpa penugasan (data lama) tetap seluruh klinik; ini ditandai `shortcut` di kode.
  - **Policy:** `QueuePolicy` (`view`, `update`, `call`) dan `AppointmentPolicy` (`update`, staf klinik untuk `view`/`delete`) menolak antrean/appointment di luar cabang tugas (403).
  - **Index dan halaman:** antrean (`QueueController::index`), dashboard resepsionis, dan daftar appointment resepsionis disaring lewat `whereHas('schedule')`. Pilihan sesi di form booking resepsionis, reschedule, dan halaman kelanjutan (handoff) hanya berisi sesi cabang tugasnya.
  - **Booking:** `BookingService::createBooking` dan `replacementPreview` menolak sesi di luar cabang tugas aktor ("Sesi ini berada di luar cabang tugas Anda."). Satu titik ini mencakup booking resepsionis, kelanjutan, dan reschedule.
  - **Filter antrean:** parameter `branch_id` divalidasi milik klinik sendiri, dan untuk resepsionis juga harus cabang tugasnya. `<select>` "Cabang" tampil bila ada lebih dari satu cabang yang boleh dilihat; dokter tidak mendapat filter ini.
  - **Hapus cabang:** kini juga ditolak bila cabang itu satu-satunya cabang tugas seorang staf, supaya penghapusan tidak diam-diam membuka akses ke semua cabang.
  - **Test:** `QueueManagementTest` +1 (index, `branch_id` asing, appointment show 403, check-in 403/200, booking ditolak, admin memfilter cabang lain); `ClinicBranchManagementTest` diperbarui untuk aturan hapus baru. 173 test terkait lulus.
  - Belum ditangani: event realtime antrean masih per klinik (diverifikasi di langkah 9); halaman kelanjutan dokter (`care-continuity.show`) tidak disaring karena dokter tidak dibatasi cabang.
- **Langkah 8 selesai.**
  - **Dashboard admin:** parameter `branch` divalidasi milik klinik sendiri. Booking, pasien unik, kunjungan selesai, nilai layanan, antrean aktif, dan daftar kunjungan terbaru disaring lewat `schedule.clinic_branch_id`. `x-report.filter-bar` dipakai tanpa diubah, dengan opsi `['' => 'Semua cabang']` dari controller; filter hanya tampil bila ada lebih dari satu cabang aktif. Jumlah dokter, resepsionis, layanan, dan sesi diberi label "Seluruh klinik".
  - **Laporan klinik:** form mendapat pilihan cabang ("Seluruh klinik" untuk admin; resepsionis yang dibatasi cabang wajib memilih salah satu cabang tugasnya). `clinic_branch_id` disimpan di ekspor dan ikut masuk fingerprint, jadi `request_id` yang sama dengan cabang lain menghasilkan 409.
  - **Penyaringan metrik:** appointment, antrean, kunjungan, resep, event workflow, reschedule (cabang sesi pengganti), event audit antrean, dan entri tagihan di jenis `service` (lewat appointment asal tagihan) disaring ke cabang.
  - **Keuangan:** `finance` tetap seluruh klinik. Pilihan cabang dinonaktifkan di form, dan request yang tetap mengirim cabang ditolak ("Laporan keuangan selalu untuk seluruh klinik.").
  - **Tampilan:** CSV mendapat baris `branch` (nama cabang atau "Seluruh klinik"); halaman detail menampilkan cabang. Ekspor lama (`clinic_branch_id` null) tetap terbaca sebagai seluruh klinik.
  - **Test:** `ClinicReportsTest` +1 (cabang A = seluruh klinik, cabang B nol, activity/service per cabang READY, CSV, 409 fingerprint, finance ditolak, cabang klinik lain ditolak); `ManagementDashboardTest` +1 (angka per cabang dan "Semua cabang", label, cabang asing ditolak). Test terkait lulus.
  - Belum ditangani: `definition_version` laporan tidak dinaikkan karena definisi metrik seluruh klinik tidak berubah.
- **Langkah 9 selesai.**
  - **Realtime:** event `queue.updated` di channel klinik hanya berisi `queue_id`, nomor tampilan, status, `doctor_id`, tanggal, dan waktu update. Data yang sama sudah dikirim ke channel publik papan antrean, dan `QueueRealtimeTest` sudah mengunci bahwa nama pasien dan nomor RM tidak ikut. Halaman staf memuat ulang data dari server, yang sudah disaring per cabang. Karena itu channel per cabang tidak dibuat di fase ini.
  - **Seeder demo:** sejak fase 1, `DemoSeeder` membuat klinik dan jadwal langsung tanpa cabang. Sekarang langkah penutup `assignBranches()` membuat "Cabang Utama" per klinik, mengisi jadwal tanpa cabang, dan menugaskan dokter (ke cabang jadwalnya) serta resepsionis (ke semua cabang aktif). `DemoSeederTest` memastikan tidak ada jadwal tanpa cabang dan tidak ada staf tanpa penugasan.
  - **Test tambahan:** dokter yang praktik di dua cabang melihat antrean dari keduanya tanpa filter cabang (`QueueManagementTest`); hapus cabang yang dipakai laporan ditolak (`ClinicBranchManagementTest`).
  - **Pint, build, JS:** Pint bersih; `npm run build` berhasil; `node --test tests/partial-workflows.test.mjs` 19/19.
  - **Full suite:** 617 test (591 lulus, 26 skipped, 0 gagal).
- Fitur yang dipilih: 1, 2, 3, 4, 5, 6, 7, 10. Fitur 8 (prefix antrean per cabang) dan 9 (layar antrean per cabang) tidak masuk fase ini.
- Catatan pilihan untuk fitur 10: dokter boleh praktik di lebih dari satu cabang bila admin mengizinkannya.
- Dasar: fase 1 di atas sudah ada. Cabang ditentukan oleh `doctor_schedules.clinic_branch_id`; appointment, antrean, dan kunjungan mendapat cabangnya lewat `doctor_schedule_id`. Fase ini **tidak menambah kolom cabang** di `appointments`, `queues`, atau `visits`.

## A. Tujuan

Pemilik klinik bisa mengelola klinik dengan banyak cabang dari satu akun, dalam lima hal:

- pasien melihat dan booking per cabang;
- resepsionis hanya bekerja di cabang tempat ia ditugaskan;
- dokter praktik di cabang-cabang yang diizinkan admin;
- owner bisa melihat dashboard dan laporan per cabang;
- jam buka dan layanan bisa berbeda antarcabang.

Data klinik lain tetap tidak pernah terlihat.

## B. Kondisi kode saat ini (cek 4 Des 2026)

| Area | Kondisi | Berkas |
| --- | --- | --- |
| Hapus cabang | Policy `delete` selalu `false`; route `destroy` dikecualikan. FK `doctor_schedules.clinic_branch_id` sudah `restrictOnDelete`. | `ClinicBranchPolicy`, `routes/web.php` |
| Halaman publik | Memuat dokter, jadwal, dan layanan tanpa cabang. Booking memuat semua jadwal aktif. | `PublicClinicController`, `PublicBookingController::create`, `public/clinic.blade.php`, `public/booking.blade.php` |
| Antrean staf | Filter: tanggal, dokter, sesi, dan status. Belum ada filter cabang. | `QueueController::index`, `queues/index.blade.php` |
| Dashboard admin | Filter `from`/`to`. `x-report.filter-bar` sudah punya prop `branches` dan `branch`, tetapi sengaja tidak memiliki opsi "semua cabang". | `Admin/DashboardController`, `components/report/filter-bar.blade.php` |
| Laporan | `ClinicReportService::metrics()` menghitung per `clinic_id`. Snapshot ekspor disimpan di `clinic_report_exports` dengan fingerprint permintaan. | `ClinicReportService`, `ClinicReportController` |
| Jam operasional | Hanya di `clinic_settings` (`opening_time`, `closing_time`). Dicek di `StoreDoctorScheduleRequest` (baris ±60) dan `BookingService::validateAppointmentDate` (baris ±592). | — |
| Layanan | Berlaku untuk seluruh klinik, dikaitkan ke dokter lewat pivot dokter–layanan. `BookingService` memvalidasi bahwa layanan tersedia untuk dokter tersebut. | `BookingService` (±107), `Admin/StaffController::clinicServices` |
| Akses staf | Semua staf melihat seluruh klinik. Dokter dibatasi ke antreannya sendiri (`QueuePolicy`). Resepsionis dibatasi `clinic_id` saja. | `QueuePolicy`, `AppointmentPolicy`, `Receptionist/*Controller` |

## C. Rancangan

### C.1 Skema (satu migrasi skema + satu migrasi backfill, pola fase 1)

`clinic_branches`, kolom baru:

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `slug` | varchar 80 | Unik per klinik; backfill dari nama, misalnya `cabang-utama` |
| `opening_time` | time, nullable | Kosong berarti memakai jam klinik |
| `closing_time` | time, nullable | Kosong berarti memakai jam klinik |

Pivot baru `clinic_branch_service` (`clinic_branch_id`, `service_id`, unik berpasangan):
- Layanan tanpa baris di pivot ini tersedia di semua cabang. Data lama tetap berlaku tanpa backfill.

Pivot baru `clinic_branch_user` (`clinic_branch_id`, `user_id`, unik berpasangan):
- Menyimpan penugasan dokter dan resepsionis ke cabang.
- Clinic Admin dan owner tidak memakai pivot ini; mereka selalu bisa mengakses semua cabang.

`clinic_report_exports.clinic_branch_id`: nullable, FK `restrictOnDelete`. Kosong berarti seluruh klinik.

### C.2 Aturan per fitur

**1. Hapus cabang**
- Boleh dihapus hanya bila cabang belum pernah dipakai jadwal (aktif maupun nonaktif) dan bukan satu-satunya cabang aktif.
- Policy `delete`: `clinic.update` dan `clinic_id` sama. Cek pemakaian ada di controller dan dikembalikan sebagai pesan error, bukan 403.
- FK `restrictOnDelete` menjadi jaring pengaman terakhir. Pivot layanan dan staf ikut terhapus (`cascadeOnDelete`).
- Audit: `branch.deleted`.
- Tombol "Hapus" hanya tampil bila syarat terpenuhi. Hapus harus dikonfirmasi lewat modal yang sudah ada.

**2. Cabang di halaman publik + link booking per cabang**
- `public/clinic` menampilkan kartu per cabang aktif: nama, alamat, telepon, jam buka, dan jadwal dokter di cabang itu.
- Tiap kartu punya tombol "Booking di cabang ini" ke `public.booking.create` dengan `?cabang={slug}`.
- `PublicBookingController::create` membaca `cabang`:
  - slug aktif milik klinik itu: jadwal disaring ke cabang tersebut;
  - slug tidak dikenal, nonaktif, atau milik klinik lain: 404.
- Tanpa `cabang`, perilaku tetap seperti sekarang (semua cabang).
- Pada `store`, tidak perlu validasi tambahan: cabang mengikuti jadwal yang dipilih.
- Form cabang di admin punya input slug (otomatis dari nama, bisa diubah) dan menampilkan link publik yang bisa disalin.

**3. Filter cabang di antrean**
- Parameter `branch_id` pada `QueueController::index` divalidasi dengan `Rule::exists` cabang milik klinik.
- Query disaring lewat `whereHas('schedule', ...)`.
- `<select>` cabang hanya tampil bila klinik punya lebih dari satu cabang aktif.
- Staf yang ditugaskan ke cabang tertentu (fitur 10) hanya melihat cabangnya. Bila ia hanya ditugaskan di satu cabang, filter tidak ditampilkan.

**4. Filter cabang di dashboard admin**
- Parameter `branch` pada `Admin/DashboardController`, divalidasi seperti fitur 3.
- Metrik appointment, kunjungan, dan antrean disaring lewat `doctor_schedule.clinic_branch_id`.
- Jumlah dokter, resepsionis, dan layanan tetap untuk seluruh klinik, dengan label "seluruh klinik".
- `x-report.filter-bar` dipakai apa adanya. Opsi "Semua cabang" dibuat dengan mengirim `['' => 'Semua cabang'] + $branches` dari controller; komponen tidak diubah, jadi aturan laporan "tidak mencampur cabang" tetap berlaku untuk pemakai lain.

**5. Filter cabang di laporan klinik**
- Form permintaan laporan mendapat pilihan cabang, dengan default "Seluruh klinik".
- `clinic_branch_id` ikut masuk `request_fingerprint`, supaya laporan yang sama untuk cabang berbeda tidak dianggap duplikat.
- Jenis `activity`, `queue`, dan `service` disaring lewat appointment, lalu `doctor_schedule`, lalu cabang. Kunjungan, resep, dan event workflow mengikuti `visit`, lalu `appointment`.
- Jenis `finance` **tetap untuk seluruh klinik** di fase ini. Tagihan dan pembayaran bisa mencakup beberapa kunjungan lanjutan lintas sesi, jadi membaginya per cabang butuh aturan bisnis yang belum ada. Pilihan cabang dinonaktifkan untuk `finance`, dan request yang tetap mengirim cabang ditolak validasi.
- Nama cabang ditulis di header CSV dan di halaman detail laporan.
- Snapshot lama, yang `clinic_branch_id`-nya null, tetap valid sebagai laporan seluruh klinik.

**6. Jam operasional per cabang**
- Form cabang mendapat input jam buka/tutup (opsional, keduanya diisi atau keduanya kosong), dengan validasi `before`/`after`.
- Satu helper di model, `ClinicBranch::hours(?ClinicSetting $settings): array`, mengembalikan jam cabang atau jam klinik. Helper ini dipakai di `StoreDoctorScheduleRequest`, `BookingService::validateAppointmentDate`, dan halaman publik.
- Mengubah jam cabang ditolak bila ada jadwal aktif di cabang itu yang jatuh di luar jam baru. Pesannya menyebutkan jadwal mana yang bentrok, mengikuti pola penolakan nonaktifkan cabang.

**7. Layanan per cabang**
- Form layanan mendapat checkbox cabang dengan opsi "Semua cabang" (pivot kosong). Pilihan cabang divalidasi milik klinik sendiri.
- `BookingService::createBooking` dan `replacementPreview` menolak layanan yang tidak tersedia di cabang jadwal terpilih: "Layanan tidak tersedia di cabang ini.". Ini satu tempat validasi untuk booking publik, resepsionis, dan reschedule.
- `booking-fields` menyaring pilihan layanan menurut cabang sesi yang dipilih. Data cabang per layanan dikirim sebagai atribut `data-*`, dan penyaringan memakai Alpine yang sudah ada. Validasi server tetap menjadi sumber kebenaran.
- Kelanjutan kunjungan dengan `protected_service` tidak disaring, karena layanannya sudah terkunci dari kunjungan asal. Ini perlu dicatat di test.

**10. Penugasan staf ke cabang (dokter boleh di beberapa cabang)**
- Form staf (`Admin/StaffController`) mendapat checkbox cabang untuk role Doctor dan Receptionist, minimal satu cabang aktif. Satu staf boleh punya banyak cabang; dokter di dua cabang cukup dicentang dua-duanya.
- **Dokter:**
  - `StoreDoctorScheduleRequest` menolak `clinic_branch_id` yang bukan cabang tugas dokter tersebut: "Dokter belum ditugaskan di cabang ini.".
  - Mencabut tugas dokter dari cabang ditolak bila ia masih punya jadwal aktif di cabang itu.
  - Akses dokter ke antrean tetap "antrean miliknya sendiri", jadi semua cabang tugasnya terlihat.
- **Resepsionis:** hanya melihat dan mengelola data di cabang tugasnya. Satu helper `User::branchIds(): ?array` (null berarti semua cabang, untuk admin dan owner) dipakai di:
  - `QueueController::index` dan `QueuePolicy` (`view`/`update`/`call`, lewat `queue->schedule->clinic_branch_id`);
  - `Receptionist/AppointmentController` (index, create, store, show, cancel; jadwal yang bisa dipilih hanya di cabangnya) dan `AppointmentPolicy::isClinicStaff`;
  - `Receptionist/DashboardController`;
  - halaman kelanjutan dan reschedule, yang hanya menawarkan jadwal di cabangnya.
- **Data pasien tetap untuk seluruh klinik.** Satu pasien boleh datang ke cabang mana saja, dan rekam medis tidak dipecah per cabang.
- **Backfill:**
  - dokter ditugaskan ke cabang yang sudah dipakai jadwalnya, atau ke Cabang Utama bila belum punya jadwal;
  - resepsionis ditugaskan ke semua cabang aktif, sehingga perilakunya sama seperti sekarang;
  - setelah itu, menambah cabang baru tidak otomatis menugaskan staf lama; admin menugaskannya sendiri.
- **Realtime:** channel antrean saat ini per klinik. Resepsionis yang dibatasi cabang masih bisa menerima event antrean cabang lain lewat websocket, walaupun halaman dan aksi sudah dibatasi. Di fase ini, payload event yang dikirim ke channel klinik dicek supaya tidak memuat data pasien di luar nama tampilan antrean. Channel per cabang menjadi tindak lanjut bila ternyata diperlukan. Langkah 9 memverifikasinya.
- Audit: `staff.branches_updated`, dengan cabang lama dan cabang baru.

### C.3 Di luar fase ini

- Prefix/nomor antrean dan layar display per cabang (fitur 8, 9).
- Pembagian laporan keuangan per cabang.
- Harga layanan berbeda per cabang.
- Rekam medis atau pasien per cabang.
- Channel realtime per cabang.
- Langganan atau kuota per cabang.

## D. Langkah

Urutan disusun supaya setiap langkah bisa dirilis sendiri dan test penuh tetap hijau di setiap langkah.

| No | Langkah | Berkas utama | Selesai bila |
| --- | --- | --- | --- |
| 1 | Migrasi skema + backfill (slug, jam, 2 pivot, kolom laporan); relasi model dan factory | `make:migration` ×2, `ClinicBranch`, `Service`, `User`, `ClinicReportExport`, `ClinicBranchFactory` | `migrate` dan `migrate:rollback` berjalan; backfill idempoten (dijalankan dua kali di test); data lokal: setiap cabang punya slug, dokter punya cabang tugas |
| 2 | Hapus cabang (fitur 1) | `ClinicBranchController::destroy`, `ClinicBranchPolicy::delete`, route, `branches/index` | Cabang yang belum dipakai bisa dihapus; cabang yang sudah dipakai atau satu-satunya cabang aktif ditolak dengan pesan |
| 3 | Slug + jam cabang di form cabang (fitur 2 admin, fitur 6) | `Store/UpdateClinicBranchRequest`, `branches/form`, `ClinicBranch::hours()`, `StoreDoctorScheduleRequest`, `BookingService` | Jadwal di luar jam cabang ditolak; cabang tanpa jam memakai jam klinik |
| 4 | Halaman publik + `?cabang=` (fitur 2) | `PublicClinicController`, `PublicBookingController`, `public/clinic`, `public/booking` | Halaman profil menampilkan cabang; link cabang hanya menampilkan sesinya; slug asing menghasilkan 404 |
| 5 | Layanan per cabang (fitur 7) | `Store/UpdateServiceRequest`, `ServiceController`, `services/form`, `BookingService`, `booking-fields` | Booking layanan yang tidak tersedia di cabang ditolak di server; pilihan layanan di form tersaring |
| 6 | Penugasan staf + aturan jadwal dokter (fitur 10, bagian admin) | `StoreStaffRequest`/update, `StaffAccountService`, `staff/form`, `StoreDoctorScheduleRequest` | Dokter bisa ditugaskan ke >1 cabang; jadwal di cabang yang bukan tugasnya ditolak |
| 7 | Filter cabang di antrean + pembatasan resepsionis (fitur 3, fitur 10 bagian operasional) | `User::branchIds()`, `QueueController`, `QueuePolicy`, `AppointmentPolicy`, `Receptionist/*Controller`, `queues/index` | Resepsionis cabang A tidak bisa melihat atau mengubah antrean dan appointment cabang B (403/tersaring); admin melihat semua cabang dan bisa memfilter |
| 8 | Filter cabang dashboard + laporan (fitur 4, 5) | `Admin/DashboardController`, `admin/dashboard`, `ClinicReportController`, `ClinicReportService`, view laporan | Angka per cabang benar pada data uji dua cabang; laporan `finance` menolak cabang; snapshot lama tetap terbaca |
| 9 | Test lintas fitur, cek realtime, Pint, build | — | Lihat §E; `vendor/bin/pint --dirty --format agent`; `npm run build`; full suite hijau |

## E. Verifikasi

Test (file baru `tests/Feature/Admin/BranchPhaseTwoTest.php` atau dipecah per fitur, mengikuti test fase 1):

**Isolasi tenant**
- `?cabang=` milik klinik B di URL klinik A menghasilkan 404.
- `branch_id` atau `branch` milik klinik B di antrean, dashboard, atau laporan menghasilkan error validasi.
- Cabang klinik B tidak bisa dipakai di form layanan atau staf klinik A.

**Hapus cabang**
- Cabang yang sudah dipakai, termasuk oleh jadwal nonaktif, tidak bisa dihapus.
- Cabang aktif terakhir tidak bisa dihapus.
- Klinik lain mendapat 403.

**Jam cabang**
- Jadwal dan booking di luar jam cabang ditolak.
- Cabang tanpa jam memakai jam klinik.
- Mempersempit jam ditolak bila ada jadwal aktif yang bentrok.

**Layanan per cabang**
- Booking layanan khusus Cabang A pada sesi Cabang B ditolak, untuk booking publik, resepsionis, maupun reschedule.
- Layanan "semua cabang" bisa dibooking di cabang mana pun.

**Dokter multi-cabang**
- Dokter yang ditugaskan di A dan B bisa punya jadwal di keduanya, dan antreannya dari kedua cabang terlihat.
- Jadwal di cabang C yang bukan tugasnya ditolak.

**Resepsionis cabang A**
- Index antrean dan appointment hanya berisi data A.
- Aksi pada antrean B (check-in, call, cancel) menghasilkan 403.
- Membuat booking di jadwal B ditolak.

**Dashboard dan laporan**
- Dengan data dua cabang, angka per cabang dan "Semua cabang" benar.
- Fingerprint laporan berbeda per cabang.
- Ekspor lama dengan `clinic_branch_id` null tetap bisa diunduh.

**Backfill**
- Dokter mendapat cabang dari jadwalnya, dan resepsionis mendapat semua cabang aktif.
- Dijalankan dua kali tanpa duplikat.

**Cek manual di browser**
- Dua cabang dengan jam berbeda.
- Dokter di dua cabang.
- Resepsionis di satu cabang.
- Halaman publik dan link booking per cabang.
- Filter antrean dan dashboard.
- Semua di desktop dan mobile 375 px.

## F. Risiko

- **Otorisasi resepsionis menyentuh banyak halaman** (fitur 10). Halaman yang terlewat berarti kebocoran data antarcabang. Mitigasi:
  - satu helper `User::branchIds()`;
  - grep semua query `Queue::query()`/`Appointment::query()` di controller resepsionis;
  - test 403 untuk setiap aksi antrean.
- **Realtime per klinik**: lihat C.2 fitur 10. Diterima untuk fase ini dengan catatan.
- **Backfill di produksi**: push ke `main` langsung menjalankan `migrate --force`. Backfill harus idempoten dan dicoba dulu pada salinan data lokal. Resepsionis lama mendapat semua cabang supaya tidak ada yang tiba-tiba kehilangan akses.
- **Laporan**: mengubah fingerprint bisa membuat permintaan ulang yang identik dianggap baru. Kolom baru hanya ditambahkan ke fingerprint ketika nilainya tidak null, supaya fingerprint lama tetap sama.
- **Ukuran**: fase ini kira-kira 2–3 kali fase 1. Langkah 6–7 (fitur 10) paling berisiko, jadi sebaiknya dijadikan PR terpisah dari langkah 1–5 dan 8 supaya review Vioni lebih fokus.

---

# Lanjutan: Fase 3 — Kasir, Invoice, dan Status Pembayaran (fitur penuh)

- Tanggal: 5 Desember 2026
- Status: **Fase 3 selesai, langkah 1–9 (5 Des 2026); belum di-commit.** Full suite terakhir: 626 test (600 lulus, 26 skipped, 0 gagal). Riwayat:
  - Langkah 1: `x-billing.invoice-items` dibuat (`resources/views/components/billing/invoice-items.blade.php`). Tabel di ≥ 640 px dibungkus region geser karena `clinic-table` punya lebar minimum 52rem; di bawah 640 px tampil sebagai kartu. Empty state memakai `x-report.empty-state`. Test: `tests/Feature/BillingComponentsTest.php` (2 test lulus). Belum dipasang di halaman mana pun (langkah 6), jadi belum dicek di browser.
  - Langkah 2: `x-billing.payment-status-card` dibuat dengan props `balance`, `pendingVerificationMinor`, `compact`, dan `forPatient`. `forPatient` menyembunyikan kelebihan alokasi dan dana belum dialokasikan. Peta status mengikuti §H.2. `x-billing.money` kini tanpa newline di akhir berkas, supaya tidak ada spasi sebelum tanda baca setelah nominal. Test: 2 test baru di `BillingComponentsTest`; `PatientBillingTest`, `ReportComponentsTest`, dan `ClinicReportsTest` tetap lulus.
  - Langkah 3: `x-billing.transaction-list` dibuat dengan props `transactions`, `timezone`, dan `operate`. Setiap transaksi bisa berupa model `PatientTransaction` atau array dengan kunci yang sama. Form verifikasi dan gagalkan dipindah ke dalam komponen (bukan slot, karena Blade tidak punya slot per baris) dan tetap memakai route lama. Hanya tampil bila `operate` dan status `PENDING_VERIFICATION`. Alasan gagal hanya terlihat oleh operator. Tombol "Catat ulang penerimaan" hanya muncul untuk `FAILED` dan mengirim event Alpine `billing-retry` berisi `{kind, method, amount}`. Listener yang mengisi form penerimaan, membuat `request_id` baru, dan scroll ke form dipasang di langkah 5–6. Test: 1 test baru di `BillingComponentsTest`.
  - Langkah 4: `x-billing.receipt-preview` dibuat dengan props `document` dan `operate`. Isinya: label "Pratinjau — bukan dokumen resmi", peringatan bila dokumen bukan `ISSUED`, `x-billing.receipt` dari snapshot, dan form cetak ke `patient-billing.documents.print`. Checkbox verifikasi identitas penerima hanya tampil untuk operator. `patient-billing/print` kini memuat CSS Vite dan memakai `x-billing.receipt` untuk ketiga jenis kuitansi; dokumen non-kuitansi tetap memakai header lama. Assertion cetak di `PatientBillingTest` diganti dari "Uang diterima pada bukti ini" menjadi "Kuitansi pembayaran" dan "Uang diterima". Test: 1 test baru; `PatientBillingTest` dan `ReportComponentsTest` lulus. Halaman cetak belum dicek di browser.
  - Langkah 5: `resources/js/rme-autosave.js` mengekspor tiga fungsi yang dipakai handler `data-care-form`:
    - `setFormBusy`: menonaktifkan semua tombol submit form beserta `aria-busy` dan label `data-loading-label`; saat dipulihkan, hanya tombol yang tadi dinonaktifkannya yang diaktifkan lagi.
    - `submitFailureMessage`: untuk timeout atau koneksi putus, meminta muat ulang; untuk error server, menambahkan "Isian masih ada. Periksa lalu kirim lagi.". Pesan default server dipendekkan agar tidak dobel.
    - `applyBillingRetry`: dipanggil listener `billing-retry` untuk mengisi form bertanda `data-billing-receive` dengan `request_id` baru, lalu scroll dan fokus ke nominal. Atribut `data-billing-receive` baru dipasang di langkah 6.
  - Komponen baru `x-billing.form-feedback` (target error `role=alert` dan slot sukses opsional) dan `x-billing.submit-button`. `patient-billing/request` kini memakai `form-feedback`, sehingga semua form kasir ikut. Test: `tests/billing-form-state.test.mjs` (3 test) dan 1 test Blade; `partial-workflows.test.mjs`, `PatientBillingTest`, dan `npm run build` lulus. Test browser (`browser-partial-workflows`) belum dijalankan.
  - Langkah 6: komponen dipasang di halaman nyata.
    - `patient-billing/show`: blok saldo diganti `payment-status-card` (`forPatient` untuk pasien), form penerimaan diberi `data-billing-receive` dan `submit-button`, transaksi memakai `transaction-list`, setiap validasi dokter memakai `invoice-items` (yang terbaru diberi label "(terbaru)"), dan kuitansi memakai `receipt-preview`. Dokumen non-kuitansi tetap memakai form cetak lama.
    - Pasien melihat `invoice-items` dari validasi terbaru, tetapi tidak melihat transaksi, alasan gagal, atau tombol catat ulang.
    - `patient-billing/index`: status `compact` per tagihan untuk operator dan pasien; dokter tidak melihatnya.
    - `PatientBillingController`: `index` menghitung `balances()` per tagihan; `show` mengirim `pendingVerificationMinor` dan `invoiceReview`.
    - Daftar tagihan memakai 14 query untuk 1 tagihan; `balances()` sekitar 6 query per tagihan, jadi 20 tagihan sekitar 130 query. Ini ditandai `shortcut` di controller. Test: 1 test fitur baru di `PatientBillingTest` dengan batas query. `PatientBillingTest`, `BillingComponentsTest`, dan `WorkspacePresentationTest` lulus; build sukses. Belum dicek di browser karena DB lokal belum punya tagihan; dicek setelah seeder langkah 8.
  - Langkah 7: halaman mock `previews/cashier` (route `previews.cashier`, hanya local/testing, satu blok dengan preview lain).
    - Isinya: semua `status` termasuk status tidak dikenal, ketiga `refund_status`, dana menunggu verifikasi, versi `compact`, `invoice-items` (beberapa baris, satu baris, kosong), `transaction-list` dengan ketiga status, dan tiga state form: loading, gagal, berhasil. Pada state berhasil, `receipt-preview` ikut tampil.
    - Halaman memuat `@livewireScripts`, karena Alpine ikut Livewire dan tidak otomatis disuntikkan di halaman tanpa komponen Livewire.
    - `x-billing.form-feedback` mendapat prop `error` untuk state statis.
    - Hasil cek browser yang ikut memperbaiki komponen:
      - `invoice-items` tidak lagi memakai lebar minimum 52rem dan padding selnya dikecilkan;
      - `x-billing.money` diberi `whitespace-nowrap` supaya nominal tidak patah;
      - baris nominal `x-billing.receipt` boleh turun baris.
    - Terverifikasi di browser: "Catat ulang penerimaan" mengisi metode QRIS dan nominal 75000.00, mengganti `request_id`, mengosongkan error, dan memfokuskan nominal. Di 375 px tidak ada scroll horizontal dan rincian tampil sebagai kartu.
    - Test: 1 test preview di `BillingComponentsTest`. Test 404 di luar local/testing tidak dibuat, karena route didaftarkan saat boot dan preview lain juga tidak mengetesnya.
  - Langkah 8: `database/seeders/DemoBillingSeeder.php` dipanggil di akhir `DemoSeeder`, setelah `assignBranches()`. Semua data dibuat lewat `PatientBillingService` dengan resepsionis demo sebagai kasir dan admin demo sebagai penyetuju write-off. Skenario per kode booking:
    - `KLI-RM-001` (akun pasien demo): dibayar sebagian, tunai 25.000 ditambah transfer 50.000 yang menunggu verifikasi.
    - `KLI-RM-002`: belum dibayar.
    - `KLI-RM-003`: lunas tunai.
    - `KLI-RM-004`: QRIS menunggu verifikasi.
    - `KLI-RM-005`: transfer gagal verifikasi.
    - `KLI-RM-006`: tunai 50.000 ditambah write-off 25.000 yang disetujui, sehingga `SETTLED`.
    - Booking mendatang pertama: `DRAFT`.
    - Skenario dilewati bila tagihannya sudah punya transaksi atau pengajuan, jadi seeder idempoten. Status pengembalian dana tidak di-seed, karena penerimaan melebihi sisa tagihan ditolak service.
    - `DemoSeederTest` memeriksa peta status, ketiga status transaksi, tagihan milik akun pasien demo, dan idempotensi tiga tabel billing.
    - DB lokal diisi dengan `php artisan db:seed --class=DemoBillingSeeder`, tanpa reset, dan menghasilkan 7 tagihan.
    - Dicek di browser sebagai resepsionis: daftar tagihan menampilkan status ringkas; detail `BILL-1-00000001` menampilkan kartu "Dibayar sebagian", dana pending terpisah, daftar transaksi, rincian layanan, dan pratinjau kuitansi. Route detail adalah `/patient-billing/bills/{id}`.
  - Langkah 9:
    - Full suite PHP: 626 test (600 lulus, 26 skipped, 0 gagal).
    - Test JS unit lulus (47 test di enam berkas `*.test.mjs` non-browser). Test browser (`browser-*.test.mjs`) tidak dijalankan.
    - Pint dan `npm run build` lulus.
    - Cek browser 375 px sebagai resepsionis: daftar tagihan dan detail `BILL-1-00000005` tanpa scroll horizontal; "Catat ulang penerimaan" mengisi metode TRANSFER dan nominal 100000.00, mengganti `request_id`, dan memfokuskan nominal (form tidak dikirim).
    - Cek browser 375 px sebagai pasien demo: detail `BILL-1-00000001` menampilkan "Dibayar sebagian", dana pending, rincian layanan, dan satu pratinjau kuitansi, tanpa daftar transaksi, tombol catat ulang, atau nominal internal.
    - Belum dicek: halaman cetak kuitansi di browser, navigasi keyboard, dan tampilan laporan klinik setelah `x-billing.money` diberi `whitespace-nowrap`.
- Pelaksana: Hanif, seluruhnya. Tidak ada dependency ke orang lain:
  - **Aturan pembayaran:** sumber kebenarannya `PatientBillingService` yang sudah ada. Arti setiap status ditetapkan di §H.2 plan ini, bukan menunggu BA.
  - **Desain:** memakai design system yang sudah ada (`clinic-card`, `clinic-table`, `clinic-button-*`, `x-status-badge`, token `clinic-*`), bukan menunggu Figma Staff Web.
  - **Integrasi:** dikerjakan sendiri ke route billing yang sudah ada, yang sudah menerima JSON lewat handler `data-care-form`. Tidak ada endpoint baru dan tidak ada serah terima API.
- Tugas sprint: "Membangun komponen Laravel Blade kasir, invoice dan payment states".
- Deliverable:
  - komponen `InvoiceItems`, `PaymentStatusCard`, dan `ReceiptPreview`, ditambah komponen pendukungnya;
  - semuanya sudah terpasang di halaman kasir (Staff Web) dan halaman tagihan pasien;
  - halaman mock state loading, gagal, dan berhasil.
- Acceptance criteria:
  1. Komponen responsif (1280 px dan 375 px, tanpa scroll horizontal) dan dipakai di halaman kasir yang sebenarnya.
  2. Status pembayaran tidak ambigu: setiap status punya judul, kalimat penjelasan, dan ikon yang berbeda; dana yang belum terverifikasi tidak pernah terlihat seperti pembayaran.
  3. Selama submit, semua tombol aksi di form nonaktif dan diberi label loading. Bila gagal, isian tetap ada dan bisa langsung dikirim ulang tanpa transaksi ganda.

## G. Kondisi kode saat ini (cek 5 Des 2026)

Logika kasir sudah lengkap. Yang belum ada adalah **komponen reusable dan state UI**: tampilannya masih ditulis inline di satu halaman.

| Kebutuhan | Kondisi | Lokasi |
| --- | --- | --- |
| Alur kasir | **Ada.** Mencakup: catat penerimaan (pembayaran atau uang muka; tunai, QRIS, atau transfer), verifikasi atau gagalkan dana, usulan potongan, refund, dan write-off dengan persetujuan, bukti cetak, histori saldo, dan closing kas. | `PatientBillingController`, `PatientBillingService`, `resources/views/patient-billing/*` |
| Status tagihan | **Ada, dihitung di server.** `balances()` mengembalikan `status` (`DRAFT`, `NO_PAYMENT_DUE`, `UNPAID`, `PARTIALLY_PAID`, `PAID`, `SETTLED`), `refund_status` (`NONE`, `REFUND_DUE`, `PENDING`, `COMPLETED`), dan nominal tagihan, terbayar, write-off, sisa, kelebihan, serta dana belum dialokasikan. Status transaksi: `PENDING_VERIFICATION`, `VERIFIED`, `FAILED`. | `app/Services/PatientBillingService.php:210-223` |
| Label status | **Ada** di `x-status-badge`, berupa satu kata per status tanpa penjelasan. | `components/status-badge.blade.php` |
| Kartu status pembayaran | **Belum ada sebagai komponen.** Badge dan enam nominal ditulis inline. | `patient-billing/show.blade.php` (`data-bill-balance`) |
| Rincian item invoice | **Belum ada sebagai komponen.** Baris layanan (`lines`: `service_name`, `legal_unit_minor`, `quantity`, `provided_minor`) dari validasi klinis tampil sebagai paragraf. | `patient-billing/show.blade.php` ("Dasar layanan yang disahkan"), `PatientBillingService::recordClinicalReview` |
| Daftar transaksi | **Inline**, status per transaksi tidak memakai badge yang konsisten, dan transaksi gagal tidak punya jalan "catat ulang". | `patient-billing/show.blade.php` (`data-transactions`) |
| Daftar tagihan | **Tidak menampilkan status pembayaran** per tagihan. | `patient-billing/index.blade.php`, `PatientBillingController::index` |
| Kuitansi | **Komponen ada tetapi belum dipakai di alur nyata.** Sudah ada preview mock (local/testing) dan test. Halaman cetak resmi masih menulis kuitansi inline. | `components/billing/receipt.blade.php`, `components/billing/money.blade.php`, `previews/receipt.blade.php`, `ReportComponentsTest`, `patient-billing/print.blade.php` |
| Tombol nonaktif saat submit | **Sebagian.** Handler `data-care-form` menonaktifkan **hanya tombol yang diklik**, tanpa label loading atau `aria-busy`. Bila gagal, pesan tampil dan isian tetap ada. | `resources/js/rme-autosave.js:185-212` |
| Retry aman | **Ada.** Setiap form kasir membawa `request_id` UUID, sehingga kirim ulang tidak mencatat transaksi ganda. | `patient-billing/request.blade.php` |
| UI mock state | **Belum ada.** | — |

Kesimpulan: **tidak ada perubahan aturan bisnis, skema, atau endpoint.** Yang dikerjakan adalah komponen, state UI, pemasangan di semua halaman kasir, mock, dan test.

## H. Rancangan

Prinsip:
- Semua komponen ada di namespace `x-billing.*`, seperti `money` dan `receipt`.
- Komponen hanya menerima **array polos** (bentuk dari `balances()`, `lines`, transaksi, dan snapshot dokumen), bukan model Eloquent, supaya tetap presentasional dan mudah diuji.
- Nominal selalu dalam minor rupiah dan ditampilkan lewat `x-billing.money`.
- Data dihitung di controller, tidak di dalam komponen.

### H.1 `x-billing.invoice-items`

- Props:
  - `lines`: list `{service_name, quantity, legal_unit_minor, provided_minor}`;
  - `totalMinor`;
  - `title` (default "Rincian layanan").
- Tampilan:
  - **Layar ≥ 640 px:** tabel dengan kolom Layanan, Jumlah, Tarif, dan Diberikan, ditutup baris Total.
  - **Layar < 640 px:** satu kartu per baris, tanpa geser horizontal.
- Bila `provided_minor` < `legal_unit_minor × quantity`, keterangan "Disesuaikan dokter" ditampilkan.
- Bila `lines` kosong, tampil empty state "Belum ada layanan yang disahkan dokter".
- Urutan baris mengikuti input.
- Sumber data di halaman tagihan: validasi klinis terbaru (`PatientBillClinicalReview::lines` dan `authorized_minor`).

### H.2 `x-billing.payment-status-card` dan arti status

- Props:
  - `balance`: array hasil `balances()`;
  - `pendingVerificationMinor`: total transaksi `PENDING_VERIFICATION`, dihitung di controller;
  - `compact` (bool): untuk daftar tagihan, hanya menampilkan ikon, judul, dan sisa kewajiban.
- Arti status ditetapkan di sini dan menjadi satu-satunya peta di dalam komponen:

| `status` | Judul | Kalimat penjelasan | Warna dan ikon |
| --- | --- | --- | --- |
| `DRAFT` | Tagihan belum final | Menunggu validasi layanan oleh dokter. Pembayaran belum bisa dicatat sebagai pelunasan. | abu-abu, jam |
| `NO_PAYMENT_DUE` | Tanpa tagihan | Layanan ini tidak memerlukan pembayaran. | abu-abu, centang |
| `UNPAID` | Belum dibayar | Sisa kewajiban Rp X. | merah, tanda seru |
| `PARTIALLY_PAID` | Dibayar sebagian | Terbayar Rp Y dari Rp Z; sisa Rp X. | kuning, setengah lingkaran |
| `PAID` | Lunas | Seluruh tagihan sudah dibayar dan dananya terverifikasi. | hijau, centang |
| `SETTLED` | Selesai dengan penghapusan piutang | Sebagian tagihan dihapus (write-off Rp W). Ini bukan pelunasan tunai. | biru, dokumen |
| tidak dikenal | Status belum dikenali | Hubungi admin klinik. Jangan anggap tagihan ini lunas. | abu-abu, tanda tanya |

- `refund_status` ditampilkan di baris sendiri, tidak digabung dengan status tagihan:
  - `REFUND_DUE`: "Ada kelebihan dana Rp E yang perlu dikembalikan atau dialokasikan."
  - `PENDING`: "Pengembalian dana disetujui, menunggu diserahkan."
  - `COMPLETED`: "Dana sudah dikembalikan."
  - `NONE`: tidak ditampilkan.
- Bila `pendingVerificationMinor` > 0, tampil baris terpisah: "Rp X menunggu verifikasi dana dan belum dihitung sebagai pembayaran".
- Nominal yang selalu tampil: "Sisa kewajiban" dan "Terbayar (terverifikasi)". "Write-off", "Kelebihan", dan "Dana belum dialokasikan" hanya tampil bila tidak nol.
- Warna tidak pernah menjadi satu-satunya pembeda: judul dan ikon selalu ada, dan ikon diberi `aria-hidden`.

### H.3 `x-billing.transaction-list`

- Props: `transactions` (list `{id, kind, method, amount_minor, status, created_at, verified_at, failure_reason}`), dan `timezone`.
- Setiap baris memakai `x-status-badge` dengan kalimat pendek:
  - `PENDING_VERIFICATION`: "Belum dihitung sampai dana dicek";
  - `VERIFIED`: "Dihitung sebagai pembayaran";
  - `FAILED`: "Tidak dihitung", disertai alasan gagal.
- Transaksi `FAILED` mendapat tombol "Catat ulang penerimaan". Tombol ini mengisi form penerimaan dengan jenis, metode, dan nominal yang sama lewat Alpine, lalu scroll ke form. Form tetap membawa `request_id` baru, jadi tercatat sebagai transaksi baru.
- Form verifikasi dan gagalkan yang sudah ada tetap dirender lewat slot per baris, sehingga aturan otorisasinya tidak berubah.

### H.4 `x-billing.receipt-preview`

- Membungkus `x-billing.receipt` yang sudah ada, ditambah label "Pratinjau — bukan dokumen resmi" dan tombol cetak.
- Tombol cetak memakai route `patient-billing.documents.print` yang sudah ada, supaya penomoran dan audit cetak tetap lewat server.
- Dipakai di bagian "Bukti penerimaan" pada `patient-billing/show`, dengan data dari snapshot dokumen, untuk staf maupun pasien.
- `patient-billing/print` memakai `x-billing.receipt` untuk `PAYMENT_RECEIPT`, `DEPOSIT_RECEIPT`, dan `REFUND_RECEIPT`, supaya isi pratinjau dan cetak selalu sama. `WRITE_OFF_STATEMENT` tetap inline karena bukan kuitansi.

### H.5 State submit: loading, gagal, berhasil

Handler `data-care-form` di `rme-autosave.js` diperluas, tetap satu handler dan tanpa library baru:
- **Saat submit:**
  - semua `button[type=submit]` di form dinonaktifkan;
  - form diberi `aria-busy="true"`;
  - teks tombol yang diklik diganti dengan `data-loading-label` bila atribut itu ada, misalnya "Menyimpan…".
- **Saat gagal:**
  - tombol aktif kembali dan teks asli dikembalikan;
  - `aria-busy` dihapus;
  - pesan tampil di `[data-care-error]`, ditambah kalimat "Isian masih ada. Periksa lalu kirim lagi.";
  - `request_id` tidak diganti, jadi kirim ulang tetap idempoten.
- **Saat berhasil:** redirect seperti sekarang. Pesan sukses memakai flash `status` di layout; controller kasir yang belum mengirim pesan sukses dilengkapi.
- **Timeout (30 detik) atau jaringan putus:** pesan khusus "Koneksi terputus. Data mungkin sudah tersimpan; muat ulang halaman untuk memastikan sebelum mengirim lagi." Pada kondisi ini `request_id` lama tetap aman dipakai ulang.

Komponen pendukung:
- `x-billing.form-feedback`: merender `[data-care-error]` (`role="alert"`, `aria-live`) dan slot sukses opsional, sehingga semua form kasir memakai markup error yang sama.
- `x-billing.submit-button`: membungkus `x-clinic-button` dengan `type="submit"` dan `data-loading-label`.

### H.6 Pemasangan di halaman

- **`patient-billing/show`:**
  - `payment-status-card` menggantikan blok saldo inline;
  - `invoice-items` menggantikan paragraf "Dasar layanan yang disahkan";
  - `transaction-list` menggantikan daftar transaksi;
  - `receipt-preview` dipakai di bagian bukti penerimaan;
  - semua form kasir (penerimaan, verifikasi, gagalkan, usulan, koreksi) memakai `form-feedback` dan `submit-button`.
- **`patient-billing/index`:** setiap tagihan menampilkan `payment-status-card` versi `compact`. `balances()` dipanggil per baris; halaman berisi maksimal 20 tagihan, dan jumlah query diukur di test.
- **`patient-billing/print`:** memakai `x-billing.receipt`.
- **Tampilan pasien:** status card memakai teks yang sama, tetapi nominal internal (kelebihan dan dana belum dialokasikan) disembunyikan, mengikuti aturan tampilan pasien yang sudah ada.

### H.7 UI mock

- Halaman `previews/cashier`, hanya aktif di local/testing seperti tiga preview yang sudah ada, berisi mock data untuk:
  - `invoice-items`: satu baris, beberapa baris, baris yang disesuaikan dokter, dan kosong;
  - `payment-status-card`: setiap `status`, setiap `refund_status`, kondisi ada dana menunggu verifikasi, dan versi `compact`;
  - `transaction-list`: ketiga status transaksi, termasuk tombol "Catat ulang penerimaan";
  - form penerimaan dalam tiga state statis: loading (semua tombol nonaktif, "Menyimpan…"), gagal (pesan error, isian utuh, tombol aktif), dan berhasil (pesan sukses dan `receipt-preview`).
- Halaman ini menjadi bahan screenshot untuk kolom "Hasil Pengerjaan".

### H.8 Seeder demo

`DemoSeeder` ditambah tagihan contoh untuk setiap status: belum dibayar, dibayar sebagian, lunas, ada transaksi menunggu verifikasi, ada transaksi gagal, dan selesai dengan write-off. Semua dibuat lewat `PatientBillingService`, supaya status dan nominalnya sama dengan alur nyata dan bisa dicek langsung di browser.

### H.9 Tidak dikerjakan

- Perubahan aturan bisnis, status, atau perhitungan saldo.
- Endpoint atau API baru.
- Pembayaran online atau payment gateway untuk pasien.

## I. Langkah

| No | Langkah | Berkas | Selesai bila |
| --- | --- | --- | --- |
| 1 | `x-billing.invoice-items` | `components/billing/invoice-items.blade.php` | Tabel di desktop, kartu di 375 px, empty state, total benar |
| 2 | `x-billing.payment-status-card` + `compact` | `components/billing/payment-status-card.blade.php` | Peta status sesuai §H.2; dana pending terpisah; refund di baris sendiri; status tidak dikenal aman |
| 3 | `x-billing.transaction-list` + catat ulang | `components/billing/transaction-list.blade.php` | Tiga status transaksi jelas; "Catat ulang" mengisi form dengan `request_id` baru |
| 4 | `x-billing.receipt-preview` + halaman cetak | `components/billing/receipt-preview.blade.php`, `patient-billing/print.blade.php` | Isi pratinjau sama dengan cetak; penomoran dan audit cetak tetap lewat route lama |
| 5 | State submit + `form-feedback` + `submit-button` | `resources/js/rme-autosave.js`, `components/billing/form-feedback.blade.php`, `components/billing/submit-button.blade.php` | Semua tombol nonaktif saat kirim; label loading; gagal dan timeout mengembalikan tombol dengan isian utuh |
| 6 | Pasang di `show`, `index`, dan tampilan pasien | `patient-billing/show.blade.php`, `patient-billing/index.blade.php`, `PatientBillingController` (`pendingVerificationMinor`, saldo per baris) | Ketiga halaman memakai komponen; test billing lama tetap lulus |
| 7 | Halaman mock | `resources/views/previews/cashier.blade.php`, `routes/web.php` | Semua state tampil; route hanya ada di local/testing |
| 8 | Seeder tagihan demo | `database/seeders/DemoBillingSeeder.php`, `DemoSeeder` | Setiap status tagihan dan transaksi ada di data demo; `DemoSeederTest` memeriksanya |
| 9 | Test, Pint, build, full suite, cek browser | lihat §J | Full suite hijau; screenshot desktop dan 375 px |

## J. Verifikasi

**Test Blade** (file baru `tests/Feature/BillingComponentsTest.php`, mengikuti `ReportComponentsTest`):
- `invoice-items`: urutan baris, total, keterangan "Disesuaikan dokter", empty state.
- `payment-status-card`:
  - setiap `status` menghasilkan judul yang berbeda;
  - `SETTLED` dan `PARTIALLY_PAID` tidak pernah menampilkan "Lunas";
  - dana pending tampil terpisah dan tidak dijumlahkan ke "Terbayar";
  - status tidak dikenal tampil "Status belum dikenali";
  - pada tampilan pasien, nominal internal tidak muncul.
- `transaction-list`: kalimat per status; tombol "Catat ulang" hanya muncul untuk `FAILED`.
- `receipt-preview`: label pratinjau, form cetak mengarah ke route resmi, isi sama dengan `x-billing.receipt`.

**Test fitur:**
- `PatientBillingTest` yang ada tetap lulus.
- Halaman tagihan menampilkan status card, rincian layanan, dan daftar transaksi dengan data nyata.
- Daftar tagihan menampilkan status per tagihan, dengan jumlah query terukur untuk 20 tagihan.
- Route `previews.cashier` 404 di luar local/testing.
- `DemoSeederTest`: setiap status tagihan demo ada.

**Test JS** (`node --test`, mengikuti `tests/partial-workflows.test.mjs`):
- saat submit, semua tombol nonaktif, `aria-busy` aktif, dan label loading tampil;
- saat gagal dan timeout, tombol kembali aktif, label asli kembali, dan `request_id` tetap sama;
- "Catat ulang" mengisi form dan membuat `request_id` baru.

**Cek manual di browser:**
- `previews/cashier` dan tagihan demo setiap status di `patient-billing/show` dan `index`, pada 1280 px dan 375 px tanpa scroll horizontal.
- Navigasi keyboard pada tombol aksi.
- Cetak kuitansi.

## K. Risiko dan keputusan

- **Keputusan: arti status ditetapkan di §H.2** berdasarkan perilaku `balances()`. Bila aturan bisnis berubah, cukup tabel itu dan peta di dalam komponen yang diubah.
- **Keputusan: memakai design system yang ada**, tanpa desain baru. Props komponen tidak bergantung pada tampilan, jadi gaya bisa diganti tanpa mengubah pemanggil.
- **Handler `data-care-form` dipakai juga oleh RME dan kelanjutan kunjungan.** Menonaktifkan semua tombol submit ikut berlaku di sana. Perilaku ini memang diinginkan, tetapi test JS dan test RME yang ada harus tetap lulus.
- **Status per baris di daftar tagihan** menambah query. Dibatasi 20 per halaman dan diukur di test; bila terlalu berat, saldo dihitung sekali per halaman lewat agregasi `patient_bill_entries`.
- **Push ke `main` = deploy produksi.** Fase ini tidak punya migrasi, jadi risikonya hanya di tampilan dan JS. Jalankan full suite sebelum commit.
