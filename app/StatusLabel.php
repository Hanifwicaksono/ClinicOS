<?php

namespace App;

use BackedEnum;
use Illuminate\Support\Str;

class StatusLabel
{
    private const array TaskLabels = [
        'IN_PROGRESS' => 'Sedang ditangani',
    ];

    private const array EventLabels = [
        'pause' => 'Pemeriksaan dijeda',
        'resume' => 'Pemeriksaan dilanjutkan',
        'ready' => 'Siap dilanjutkan',
        'clear-ready' => 'Kesiapan dibatalkan',
        'interrupt' => 'Pelayanan dihentikan',
        'note' => 'Catatan koordinasi',
        'documentation.finalize' => 'Dokumentasi difinalisasi',
        'lead.appoint' => 'Penanggung jawab ditunjuk',
        'lead.revoke' => 'Penanggung jawab dicabut',
        'handoff.request' => 'Kelanjutan diminta',
        'handoff.accept' => 'Kelanjutan diterima',
        'handoff.decline' => 'Kelanjutan ditolak',
        'handoff.cancel' => 'Permintaan kelanjutan dibatalkan',
        'task.status' => 'Status tugas diubah',
        'task.resolve' => 'Tugas diselesaikan',
        'task.cancel' => 'Tugas dibatalkan',
        'created' => 'Instruksi dibuat',
        'revise' => 'Instruksi direvisi',
        'transfer-request' => 'Pengalihan dokter diminta',
        'transfer-accept' => 'Pengalihan dokter diterima',
        'transfer-decline' => 'Pengalihan dokter ditolak',
        'decline' => 'Kontrol ditolak pasien',
        'cancel' => 'Kontrol dibatalkan',
        'contact' => 'Pasien dihubungi',
        'complete' => 'Kontrol diselesaikan',
        'book' => 'Sesi kontrol dibuat',
        'booking.released' => 'Booking kontrol dilepas',
        'booking.replaced' => 'Booking kontrol diganti',
        'booking.continued' => 'Booking kontrol dilanjutkan',
        'visit.completed' => 'Kunjungan kontrol selesai',
    ];

    /** @param  'task'|'event'|null  $context  Where the same value needs a different label. */
    public static function for(BackedEnum|string|null $status, ?string $context = null): string
    {
        $value = $status instanceof BackedEnum ? (string) $status->value : (string) $status;

        $contextLabel = match ($context) {
            'task' => self::TaskLabels[$value] ?? null,
            'event' => self::EventLabels[$value] ?? null,
            default => null,
        };

        return $contextLabel ?? match ($value) {
            'BOOKED' => 'Terdaftar',
            'WAITING' => 'Menunggu',
            'CALLED' => 'Dipanggil',
            'IN_PROGRESS' => 'Diperiksa',
            'PAUSED' => 'Dijeda',
            'INTERRUPTED' => 'Pelayanan terinterupsi',
            'COMPLETED' => 'Selesai',
            'SKIPPED' => 'Dilewati',
            'CANCELLED' => 'Dibatalkan',
            'NO_SHOW' => 'Tidak hadir',
            'APPLIED' => 'Diterapkan',
            'CORRECTED' => 'Sudah dikoreksi',
            'PENDING_REVIEW' => 'Menunggu persetujuan',
            'NONE' => 'Tidak ada',
            'REFUND_DUE' => 'Perlu penyelesaian dana berlebih',
            'OPEN' => 'Perlu ditindaklanjuti',
            'DRAFT' => 'Draf',
            'ISSUED' => 'Berlaku',
            'SUPERSEDED' => 'Sudah diganti',
            'RECALLED' => 'Ditarik dokter',
            'REQUESTED' => 'Menunggu tinjauan',
            'ACCEPTED' => 'Diterima',
            'DECLINED' => 'Ditolak',
            'EXPIRED' => 'Berakhir',
            'READY' => 'Siap',
            'APPROVED' => 'Disetujui',
            'REJECTED' => 'Ditolak',
            'PENDING' => 'Sedang disiapkan',
            'FAILED' => 'Belum berhasil',
            'VERIFIED' => 'Terverifikasi',
            'PENDING_VERIFICATION' => 'Menunggu verifikasi dana',
            'PAID' => 'Lunas',
            'SETTLED' => 'Kewajiban diselesaikan',
            'UNPAID' => 'Belum dibayar',
            'PARTIALLY_PAID' => 'Dibayar sebagian',
            'NO_PAYMENT_DUE' => 'Tanpa tagihan',
            'RESOLVED' => 'Terselesaikan',
            'WAITING_DOCTOR' => 'Menunggu dokter',
            'WAITING_PATIENT' => 'Menunggu pasien',
            'STALE' => 'Perlu diperbarui',
            'trialing' => 'Masa percobaan',
            'free' => 'Gratis',
            'active' => 'Aktif',
            'suspended' => 'Ditangguhkan',
            'pending' => 'Menunggu pembayaran',
            'paid' => 'Lunas',
            'review' => 'Sedang ditinjau',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal',
            'refunded' => 'Dana dikembalikan',
            default => Str::headline($value),
        };
    }
}
