# Uji lapangan PC cabang ("cabut kabel")

Jalankan di cabang percontohan setelah PC cabang terpasang (lihat README.md). Dua orang: satu di cabang, satu memantau cloud. Pakai data uji, jangan pasien sungguhan, sampai semua langkah lulus.

Versi otomatis dari skenario ini ada di `tests/Feature/EdgeRowSyncTest.php`. Uji lapangan memeriksa apa yang tidak bisa dicek test: jaringan, PC, dan cara staf bekerja.

## Persiapan

- [ ] Halaman `/edge/sync` di PC cabang menunjukkan lampu **hijau**, salinan awal sudah 100%, dan halaman **Mode offline** di cloud menunjukkan cabang ini **Siap**.
- [ ] Tablet dokter dan komputer kasir membuka alamat LAN PC cabang, bukan alamat cloud.
- [ ] Catat jumlah pasien, kunjungan, dan tagihan cabang di cloud sebelum mulai.

## S1. Internet mati beberapa jam

1. Cabut kabel internet dari router (LAN klinik tetap menyala).
2. Pastikan lampu di `/edge/sync` jadi **kuning**: "Internet terputus".
3. Kerjakan minimal 10 pasien dari awal sampai akhir, sebagian pasien baru:
   - daftar dan check-in;
   - panggil;
   - periksa dan isi RME, dengan satu foto;
   - finalisasi;
   - resep;
   - tagihan;
   - bayar tunai.
4. Pastikan nomor RM dan tagihan yang tercetak memuat kode cabang, misalnya `-C2-`.
5. Pasang lagi kabel internet. Dalam 2–3 menit, "menunggu sinkron" jadi 0 dan lampu kembali **hijau**.
- [ ] Di cloud, semua pasien, kunjungan, RME (termasuk foto), dan tagihan muncul satu kali dengan nomor yang sama persis.
- [ ] Total kas di cloud sama dengan total di PC cabang.

## S2. Booking online saat cabang offline

1. Saat internet cabang dicabut, buat booking online lewat halaman booking publik untuk cabang ini.
2. Booking mendapat nomor `B-…`, dan walk-in di cabang tetap memakai `A-…`.
- [ ] Setelah internet kembali, booking muncul di antrean PC cabang tanpa nomor yang bentrok.

## S3. Data pasien diubah di dua tempat

1. Saat cabang offline, ubah nomor HP pasien X di PC cabang dan alamatnya di cloud.
2. Ubah juga nama pasien Y di kedua tempat dengan nilai berbeda.
- [ ] Setelah sinkron, nomor HP dan alamat pasien X sama-sama tersimpan.
- [ ] Nama pasien Y memakai versi cloud, dan muncul kartu "perlu dicek" di `/edge/sync`.

## S4. Sinkron terputus di tengah jalan

1. Saat banyak data menunggu terkirim, cabut kabel internet beberapa detik setelah tersambung, lalu pasang lagi.
- [ ] Tidak ada pasien, kunjungan, atau pembayaran ganda di cloud.

## S5. Staf dinonaktifkan

1. Nonaktifkan akun staf uji di cloud.
- [ ] Dalam 1–2 menit, staf itu keluar otomatis dari PC cabang dan tidak bisa login lagi.

## S6. PC dicabut

1. Di cloud **Mode offline**, klik **Cabut PC**.
- [ ] Lampu PC cabang jadi **merah**, dan sinkron ditolak.
- [ ] Buat kode baru, lalu pasang ulang PC: PC berfungsi lagi.

## Tambahan di PC sungguhan

- [ ] PC dimatikan lalu dinyalakan lagi (atau mati listrik): ClinicOS kembali bisa dibuka tanpa ada yang perlu dijalankan.
- [ ] Antrean di layar TV ruang tunggu dan di tablet ikut berubah secara langsung saat pasien dipanggil (realtime LAN).
- [ ] Besok paginya, `/edge/sync` menunjukkan cadangan terakhir pukul 21:30.
- [ ] Jalankan ulang installer dengan paket rilis baru: data dan foto tetap ada.

Catat setiap langkah yang gagal, beserta jam dan foto layarnya, sebelum mengulang.
