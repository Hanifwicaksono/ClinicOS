<?php

namespace App\Services\Edge;

use Carbon\CarbonImmutable;

/**
 * The branch PC's condition in one traffic light, for staff who should not need to read logs. Red needs a
 * technician, yellow keeps serving patients but deserves a look, green needs nothing.
 */
class EdgeHealth
{
    public function __construct(private EdgeConnectionState $connection, private PendingSyncCounter $counter) {}

    /**
     * @return array{level: string, headline: string, reasons: list<string>, lan_urls: list<string>, disk_free_percent: int|null, last_backup_at: CarbonImmutable|null}
     */
    public function forClinic(int $clinicId): array
    {
        $red = [];
        $yellow = [];
        $summary = $this->counter->forClinic($clinicId);
        $snapshot = EdgePullAgent::snapshotProgress();
        $diskFree = $this->diskFreePercent();
        $lastBackup = EdgeState::get('last_backup_at');
        $lastBackupAt = $lastBackup ? CarbonImmutable::parse($lastBackup) : null;

        foreach (array_filter([EdgeState::get('push_error'), EdgeState::get('pull_error')]) as $error) {
            $red[] = $error;
        }

        if ($diskFree !== null && $diskFree < 5) {
            $red[] = "Disk PC hampir penuh (sisa {$diskFree}%). Hapus berkas lain atau hubungi teknisi.";
        } elseif ($diskFree !== null && $diskFree < 15) {
            $yellow[] = "Sisa disk PC tinggal {$diskFree}%.";
        }

        if ($error = EdgeState::get('backup_error')) {
            $red[] = 'Cadangan malam gagal: '.$error;
        } elseif (($lastBackupAt ?? $this->workingSince())->lt(now()->subHours(36))) {
            $yellow[] = 'Belum ada cadangan database dalam 36 jam terakhir.';
        }

        if ($snapshot < 100) {
            $yellow[] = "Data cabang masih disalin dari cloud ({$snapshot}%).";
        }

        if ($this->connection->wanOnline() === false) {
            $yellow[] = 'Internet terputus. Pelayanan tetap berjalan; data dikirim otomatis saat tersambung.';
        }

        if ($summary['conflict'] + $summary['failed'] > 0) {
            $yellow[] = ($summary['conflict'] + $summary['failed']).' data perlu dicek di bawah.';
        }

        if ($summary['is_stale']) {
            $yellow[] = "{$summary['pending']} data belum terkirim lebih dari ".intdiv(config('edge.stale_after_seconds'), 60).' menit.';
        }

        [$level, $headline] = match (true) {
            $red !== [] => ['red', 'Perlu teknisi'],
            $yellow !== [] => ['yellow', 'Berjalan, ada yang perlu diperhatikan'],
            default => ['green', 'Semua baik'],
        };

        return ['level' => $level, 'headline' => $headline, 'reasons' => [...$red, ...$yellow], 'lan_urls' => $this->lanUrls(), 'disk_free_percent' => $diskFree, 'last_backup_at' => $lastBackupAt];
    }

    /** A new PC has had no night yet to make its first backup, so its age counts as the last backup. */
    private function workingSince(): CarbonImmutable
    {
        if ($since = EdgeState::get('working_since')) {
            return CarbonImmutable::parse($since);
        }

        EdgeState::put('working_since', now()->toIso8601String());

        return CarbonImmutable::now();
    }

    private function diskFreePercent(): ?int
    {
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        return $free === false || $total === false || $total <= 0 ? null : (int) floor(100 * $free / $total);
    }

    /**
     * Addresses tablets on the clinic network can open.
     *
     * @return list<string>
     */
    private function lanUrls(): array
    {
        $ips = array_filter(gethostbynamel(gethostname()) ?: [], fn (string $ip): bool => ! str_starts_with($ip, '127.'));

        return array_values(array_map(fn (string $ip): string => 'http://'.$ip, $ips));
    }
}
