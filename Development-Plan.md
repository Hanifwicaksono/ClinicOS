# ClinicOS — Rencana Perbaikan Bug Add-on Odontogram

- Tanggal: 29 November 2026
- Status: P0–P6 sudah diimplementasikan dan diverifikasi pada SQLite dan MySQL: suite penuh 577 test, 551 lulus, 3.710 assertion, 26 skip (opt-in). Audit data nyata: 0 baris `addon_periods`, jadi tidak ada add-on terdampak untuk dipulihkan. DOKU sandbox dan test balapan khusus checkout/callback add-on belum dijalankan.
- Pemilik keputusan produk: pengguna
- Sasaran: add-on yang sudah dibayar selalu punya status jujur dan entitlement konsisten; grant platform tidak menghanguskan add-on; kegagalan aktivasi tidak meninggalkan pembayaran menggantung.
- Dasar bukti: audit kode, probe PHPUnit sementara (sudah dihapus), regression test baru, suite SQLite dan MySQL, serta audit read-only data aplikasi. MySQL sebelumnya mati saat audit awal; kini tersedia dan dipakai untuk verifikasi ulang. Probe dan suite tidak membuktikan DOKU sandbox atau race khusus alur add-on.
- Dokumen ini menggantikan rencana implementasi add-on sebelumnya sebagai acuan perbaikan bug. Keputusan produk yang masih berlaku diringkas di §1.
- Keputusan yang diterapkan: P1 entitlement edit menerima `manual_grant`; P3 memakai cascade revoke add-on saat periode paket direvoke (bukan memblokir downgrade); P5 hanya copy katalog, tanpa grant add-on platform; P6 mulai add-on dari `item->starts_at`.

## 1. Aturan yang dipertahankan

- RME General tersedia pada Free, Individual, dan Team sesuai batas operasional paket.
- Odontogram hanya untuk klinik Individual/Team berbayar aktif. Trial, Free, expired, dan suspended tidak memberi hak edit.
- Add-on dibayar sekali untuk sisa periode paket utama, berakhir bersama periode tersebut, dan tidak diperpanjang otomatis.
- Setelah add-on berakhir atau direfund, dokter yang ditugaskan tetap dapat membaca odontogram historis; perubahan baru ditolak.
- Hanya dokter yang ditugaskan pada visit/rekam medis yang boleh melihat atau mengubah isi odontogram. Owner, resepsionis, pasien, dan Platform Admin tidak memperoleh akses medis.
- Redirect browser, invoice pending, nominal salah, signature salah, dan event duplikat tidak boleh mengaktifkan hak.
- Invoice, periode, event, audit, dan rekam medis tidak dihapus saat refund atau pencabutan hak.

## 2. Temuan bug

| ID | Severity | Gejala | Akar masalah | Lokasi/bukti |
| --- | --- | --- | --- | --- |
| B1 | Kritis | Grant platform yang menurunkan paket menghentikan periode berbayar, tetapi add-on tidak ikut dicabut atau dipindahkan. Add-on yang sudah dibayar menjadi yatim dan histori tetap "Aktif". | `revokeFuturePeriods()` merevoke periode paket tanpa menangani `addon_periods`; `grant()` menganggap paket lebih rendah sebagai downgrade. | `app/Services/SubscriptionService.php:136-143`, `:602-609`; probe paid Team + addon → grant Individual: `canEdit=false`, addon `revoked_at=null`, periode paid `revoked_at=now`. |
| B2 | Tinggi | Add-on yang sudah dibayar tidak pernah aktif atau pulih lewat grant platform, termasuk grant paket yang sama atau lebih tinggi. | `currentPaidPeriod()` hanya menerima `source=payment`; `manual_grant` dan `legacy_migration` selalu dikecualikan. | `app/Services/AddonService.php:36-38`; probe grant setelah addon aktif. |
| B3 | Tinggi | Add-on yang dibayar saat trial atau untuk renewal terjadwal tidak aktif sekarang, tanpa label "Terjadwal". Halaman justru menyebut add-on hanya untuk paket berbayar aktif. | Add-on mengikuti `nextPeriodStart()` sehingga `starts_at` di masa depan, tetapi UI hanya punya state aktif/belum aktif. | `app/Services/SubscriptionService.php:571-579`; probe bayar saat trial: addon `starts_at=akhir trial`, `canEdit=false`. |
| B4 | Sedang | Histori menampilkan "Aktif" untuk add-on terjadwal, add-on yang periode induknya direvoke, atau paket utama yang sudah direfund. Tanggal histori memakai UTC, bukan zona waktu klinik. | Status histori hanya memeriksa `ends_at->isPast()`; tidak memeriksa `starts_at`, `revoked_at` induk, atau status pembayaran induk. | `resources/views/subscription/addons/index.blade.php:43`; probe refund paket utama menampilkan "Aktif" dan "Belum aktif" sekaligus. |
| B5 | Sedang | Pembayaran add-on yang gagal aktivasi membuat seluruh transaksi rollback. Payment tetap `Pending` walau DOKU sudah menagih, event tidak tersimpan, dan DOKU retry berulang. | `AddonService::activate()` melempar `DomainException` di dalam transaksi `processProviderPayload()` tanpa jalur `Review`. | `app/Services/DokuPaymentService.php:187-321`; `app/Services/AddonService.php:105-148`; probe dua invoice addon periode sama: `status=pending`, `events=0`. |
| B6 | Sedang | Refund pembayaran paket utama tidak mencabut add-on yang dibeli lewat invoice terpisah. Akses hilang, add-on tetap tercatat aktif, histori menyesatkan. | `recordManualRefund()` hanya mencabut add-on berdasarkan `payment_id` invoice yang direfund, bukan periode paket yang terdampak. | `app/Services/DokuPaymentService.php:333-361`; probe refund paket: `canEdit=false`, addon `revoked_at=null`. |
| B7 | Rendah | Toggle add-on di halaman platform tidak mengaktifkan add-on klinik mana pun. | Kontrol platform hanya mengubah katalog `addon_prices.is_active`, bukan entitlement per klinik. | `app/Http/Controllers/Platform/SubscriptionPlanController.php:61-70`, `resources/views/platform/subscription-plans/index.blade.php:9-19`. |
| B8 | Rendah | Prorata dihitung dari waktu checkout, tetapi `starts_at` add-on memakai waktu pembayaran. Pembayaran yang terlambat membayar hari layanan yang tidak dipakai. | `activate()` memakai `paidAt` sebagai awal, bukan `item->starts_at` dari kutipan. | `app/Services/AddonService.php:144`; bandingkan `quoteCurrent()` `:99`. |

## 3. Keputusan produk yang perlu dikonfirmasi

- Status: keputusan 1–4 sudah diambil dan diterapkan sesuai ringkasan di bagian atas. Keputusan 5 selesai untuk pemeriksaan data (0 baris add-on), tetapi pemulihan per klinik tetap manual bila nanti ditemukan data terdampak.

1. **Sumber entitlement edit.** Rekomendasi: pisahkan periode untuk *membeli* (harus `source=payment`) dan periode untuk *mengedit* (`payment` atau `manual_grant`), agar add-on yang sudah dibayar tidak mati saat admin memberi paket. Perubahan ini tidak boleh membuka pembelian add-on baru pada grant manual.
2. **Aksi downgrade/Free saat ada periode paid, periode terjadwal, atau add-on aktif.** Opsi: (a) blokir dan arahkan ke reversal grant terpilih, (b) cascade revoke add-on + alur refund, (c) pindahkan add-on ke periode pengganti. Rekomendasi: (a), dengan (b) sebagai jalur terkontrol.
3. **Add-on yang dibayar saat trial/renewal.** Opsi: tampilkan "Terjadwal" saja, atau berlaku langsung sejak pembayaran. Rekomendasi: tampilkan "Terjadwal" dan jangan menyatakan aktif sebelum `starts_at`; pemberian akses lebih awal adalah keputusan komersial terpisah.
4. **Pemberian add-on oleh platform.** Bila platform memang harus bisa memberi akses tanpa pembayaran, tambahkan grant add-on per klinik dengan alasan, aktor, waktu, dan audit. Bila tidak, perjelas bahwa toggle platform hanya katalog.
5. **Data klinik yang sudah terdampak.** Perlu audit read-only dan koreksi/refund manual dengan audit; jangan melakukan backfill destruktif atau menghapus histori.

## 4. Urutan patch

| Tahap | Perubahan | Berkas utama | Acceptance |
| --- | --- | --- | --- |
| P0. Status jujur | Tambah satu resolver status add-on: `revoked` → Dibatalkan; `starts_at > now` → Terjadwal; `ends_at <= now` → Berakhir; periode induk direvoke/refund → Tidak berlaku; selain itu Aktif. Badge dan tabel memakai resolver yang sama, tanggal memakai zona waktu klinik. | `app/Services/AddonService.php`, `app/Http/Controllers/SubscriptionAddonController.php`, `resources/views/subscription/addons/index.blade.php` | Terjadwal, aktif, berakhir, direvoke, refund, dan zona waktu WIB tampil konsisten; tidak ada lagi "Aktif" + "Belum aktif" bersamaan. |
| P1. Aktivasi gagal → Review | Tangkap `DomainException` dari `AddonService::activate()` di jalur notifikasi/rekonsiliasi; set payment `Review`, catat audit dan event `rejected_addon_*`, balas 200 agar DOKU berhenti retry. Tambah cek target `revoked_at` dan `source=payment` di pre-check add-on. | `app/Services/DokuPaymentService.php`, `app/Services/AddonService.php` | Invoice duplikat, target direvoke, atau snapshot tidak cocok menghasilkan `Review` + event, bukan `Pending`/retry berulang. |
| P2. Entitlement edit | Tambah `entitledPeriod()` (payment atau manual_grant) untuk `canEdit()`; pertahankan `purchasablePeriod()` berbasis payment untuk `quoteCurrent()` dan checkout. | `app/Services/AddonService.php`, `app/Http/Requests/Doctor/SaveMedicalRecordRequest.php`, `app/Services/VisitWorkflowService.php` | Add-on yang sudah dibayar tetap aktif setelah grant platform; Free/trial/grant tanpa add-on tetap tidak bisa membeli atau menulis odontogram. |
| P3. Lindungi grant destruktif | Blokir downgrade/Free bila ada periode paid atau add-on aktif/terjadwal, atau jalankan cascade revoke add-on dengan audit dan alur refund. Jangan meninggalkan add-on yatim. | `app/Services/SubscriptionService.php`, `app/Http/Controllers/Platform/SubscriptionGrantController.php`, `resources/views/platform/tenants/show.blade.php` | Percobaan downgrade pada klinik dengan add-on menghasilkan penolakan jelas atau pencabutan konsisten; tidak ada add-on "Aktif" tanpa akses. |
| P4. Refund terhubung periode | Tambah pencabutan add-on berdasarkan `subscription_period_id` saat refund paket utama, bukan hanya `payment_id`. | `app/Services/AddonService.php`, `app/Services/DokuPaymentService.php` | Refund paket utama menghentikan edit dan status histori berubah; invoice, periode, dan rekam medis tetap tersimpan. |
| P5. UI platform | Bila grant add-on disetujui, tambah aksi per klinik dengan audit; bila tidak, ubah copy katalog agar tidak menyiratkan aktivasi klinik. | `app/Http/Controllers/Platform/SubscriptionPlanController.php`, `resources/views/platform/subscription-plans/index.blade.php`, `resources/views/platform/tenants/show.blade.php` | Platform Admin memahami perbedaan katalog vs entitlement; tidak ada akses isi medis. |
| P6. Prorata dan awal hak | Mulai add-on dari `item->starts_at` bila masih dalam periode target; validasi snapshot tetap wajib. | `app/Services/AddonService.php` | Pembayaran terlambat tidak memotong hari yang sudah dibayar; harga tetap tidak melebihi harga penuh. |

Urutan rilis: P0 dan P1 dapat dirilis bersamaan setelah review. P2–P4 menunggu keputusan §3. P5 hanya bila grant add-on platform disetujui; jika tidak, cukup perubahan copy.

## 5. Regression test wajib

- Paid Team + addon → grant Individual: ditolak, atau addon dan periode berhenti konsisten; tidak ada kombinasi badge "Aktif" dan "Belum aktif".
- Addon sudah dibayar → grant paket sama/lebih tinggi: `canEdit` tetap benar; grant tidak memberi addon gratis pada klinik tanpa addon.
- Bayar paket + addon saat trial: halaman dan histori menampilkan "Terjadwal"; setelah trial berakhir hak aktif tepat waktu.
- Renewal dengan addon: addon lama berakhir bersama periode lama; periode baru hanya aktif bila addon dipilih lagi.
- Riwayat: terjadwal, aktif, berakhir, direvoke, refund paket utama, dan tampilan tanggal zona waktu klinik.
- Invoice addon duplikat atau target periode direvoke sebelum callback: payment `Review`, event tercatat, tidak ada retry tanpa akhir, tidak ada addon setengah aktif.
- Refund paket utama dan refund addon: keduanya menghentikan edit, tetapi histori dan invoice tetap ada.
- Request manual odontogram saat entitlement mati tetap ditolak; RME General dan finalisasi visit tetap berjalan.
- Regression existing: `OdontogramAddonTest`, `RmeGeneralDentalTest`, `SubscriptionEnforcementTest`, test platform grant/payment, dan `qa-audit` yang relevan.

## 6. Audit dan pemulihan klinik terdampak

- Jalankan audit read-only untuk mencari `addon_periods` tanpa `revoked_at` yang periode induknya `revoked_at` tidak null atau pembayaran induknya bukan `Paid`.
- Jangan memperbaiki data dengan update massal tanpa persetujuan. Setiap pemulihan memakai grant/refund terkontrol, alasan, aktor, dan audit.
- Bila periode paid sudah direvoke oleh downgrade, keputusan apakah add-on dipulihkan, dipindahkan, atau direfund harus dicatat per klinik; kode saja tidak memulihkan uang atau periode yang sudah hilang.

## 7. Gate rilis perbaikan

- Test terfokus setiap tahap lulus, lalu suite terkait; jalankan `vendor/bin/pint --dirty --format agent` dan `npm run build` bila ada perubahan tampilan.
- Uji dua proses bersamaan pada MySQL untuk checkout ganda, callback ganda, dan grant/reversal bersamaan; SQLite tidak membuktikan lock.
- Uji DOKU sandbox end-to-end: addon-only, gabungan, callback terlambat, duplikat, nominal salah, dan refund. Tidak memakai pembayaran nyata untuk test rutin.
- Audit data klinik terdampak selesai dan keputusan §3 disetujui sebelum P2–P4 dirilis.
- Migrasi tambahan hanya bila grant add-on per klinik disetujui; migrasi harus additive dan tidak menghapus histori.

## 8. Batas rencana

- Tidak mencakup auto-renewal, harga per dokter, paket dental baru, perubahan domain diagnosis/resep, billing pasien, SPA, atau penghapusan data odontogram.
- Tidak mencakup redesign halaman komersial di luar status, copy, dan kontrol entitlement yang disebut di atas.
- Bug B1–B8 sudah ditangani sesuai §9. B7 sengaja tidak dijadikan fitur grant add-on; hanya copy katalog yang diperjelas. Sisa gate rilis ada di §7 dan §9.

## 9. Hasil perbaikan

- Tanggal verifikasi: 29 November 2026.
- Lingkungan: SQLite in-memory dan MySQL `clinicos_testing`. Concurrency opt-in memakai schema MySQL sementara yang dibuat dan dihapus test.
- Test add-on terfokus: `OdontogramAddonTest` **15 test / 86 assertion lulus di SQLite dan MySQL**.
- Suite penuh: **577 test, 551 lulus, 26 skip, 3.710 assertion** di SQLite dan MySQL.
- Concurrency MySQL opt-in: **25 test / 157 assertion lulus** (workflow umum, bukan race khusus add-on).
- Audit data aplikasi: **0 baris `addon_periods`**. Tidak ada add-on yatim atau klinik yang perlu dipulihkan saat ini.
- `vendor/bin/pint --dirty --format agent` dan `git diff --check` lulus. Tidak ada perubahan JS/CSS, jadi `npm run build` tidak dijalankan.

| ID | Status | Perbaikan | Bukti / sisa |
| --- | --- | --- | --- |
| B1 | Selesai untuk konsistensi akses/status | `revokeFuturePeriods()` mencabut `addon_periods` milik periode paket yang direvoke. Badge berubah menjadi "Dibatalkan", bukan "Aktif". | Test `test_platform_downgrade_revokes_paid_addon_and_history_shows_cancelled`; test platform downgrade lama tetap lulus. Uang add-on tidak direfund otomatis; refund tetap manual dengan audit. |
| B2 | Selesai | `entitledPeriod()` menerima periode `payment` atau `manual_grant` untuk edit. Pembelian add-on tetap hanya dari periode `payment` yang sudah dibayar. | Test `test_plan_grant_keeps_paid_addon_entitlement_without_granting_a_new_addon`; `test_manual_grant_does_not_unlock_paid_addon_checkout` tetap lulus. |
| B3 | Selesai | Status `scheduled` + badge "Terjadwal" + teks "Odontogram aktif mulai <tanggal>". Hak edit tidak dipercepat sebelum `starts_at`. | Test `test_addon_purchased_during_trial_is_scheduled_until_trial_ends`, termasuk hak aktif setelah trial berakhir. |
| B4 | Selesai | Satu resolver status: `revoked` → Dibatalkan, induk direvoke → Tidak berlaku, `starts_at > now` → Terjadwal, `ends_at <= now` → Berakhir, selain itu Aktif. Tanggal memakai zona waktu klinik. | Test trial (tanggal WIB), downgrade (Dibatalkan), dan `test_history_marks_addon_with_revoked_parent_period_as_inactive`. |
| B5 | Selesai untuk invoice add-on | Pre-check target (`source=payment`, belum direvoke) dan `DomainException` saat aktivasi menghasilkan payment `Review`, audit `payment.notification_rejected`, event `rejected_addon_activation`; DOKU tidak retry tanpa akhir. | Test `test_duplicate_paid_addon_invoice_is_flagged_for_review`. Sisa: pembayaran gabungan paket+addon yang addon-nya gagal aktivasi dapat menyisakan periode paket aktif dengan payment `Review`; belum diuji dan perlu keputusan bila terjadi. |
| B6 | Selesai | Refund memakai `revokeForRefundedPayment()` yang mencabut addon berdasarkan `subscription_period_id` maupun `payment_id`. | Assertion addon `revoked_at` pada `test_owner_can_buy_prorated_addon_after_paid_plan_is_active`; invoice, periode, dan rekam medis tetap tersimpan. |
| B7 | Tidak diperbaiki sebagai fitur (keputusan P5) | Copy halaman platform menegaskan toggle hanya status katalog dan tidak mengaktifkan add-on klinik. | Tidak ada grant add-on per klinik. Bila nanti dibutuhkan, buat aksi grant dengan alasan, aktor, dan audit. |
| B8 | Selesai | `activate()` memakai `item->starts_at` bila masih dalam periode target, bukan waktu pembayaran. | Assertion `starts_at` addon sama dengan item kutipan pada test pembelian prorata. |

### 9.1 Berkas yang berubah

- `app/Services/AddonService.php`
- `app/Services/DokuPaymentService.php`
- `app/Services/SubscriptionService.php`
- `app/Http/Controllers/SubscriptionAddonController.php`
- `resources/views/subscription/addons/index.blade.php`
- `resources/views/platform/subscription-plans/index.blade.php`
- `tests/Feature/OdontogramAddonTest.php`
- `Development-Plan.md`

### 9.2 Sisa gate sebelum rilis

- DOKU sandbox end-to-end: addon-only, gabungan, callback terlambat, duplikat, nominal salah, dan refund.
- Test balapan khusus add-on pada MySQL: checkout ganda, callback ganda, dan grant/reversal bersamaan.
- Keputusan produk bila pembayaran gabungan gagal di tahap add-on (B5) benar-benar terjadi.
- Pemulihan manual per klinik hanya bila audit berikutnya menemukan `addon_periods` tanpa `revoked_at` dengan induk direvoke atau tidak dibayar. Saat ini hasil audit nol.