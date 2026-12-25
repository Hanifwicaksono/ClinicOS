<?php

namespace App\Services\Edge;

use App\Models\Clinic;
use Illuminate\Http\Client\ConnectionException;

/**
 * Edge side: tells the cloud how this branch PC is doing, so the owner sees it from anywhere.
 */
class EdgeHeartbeat
{
    public function __construct(private EdgeCloudClient $cloud, private EdgeHealth $health, private PendingSyncCounter $counter) {}

    /** False when the cloud could not be told; the next sync round simply tries again. */
    public function send(): bool
    {
        try {
            return $this->cloud->post('/edge-sync/heartbeat', $this->payload())->successful();
        } catch (ConnectionException) {
            return false;
        }
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        // Before the first copy brings the clinic row, the counters simply have nothing to count.
        $clinicId = (int) Clinic::query()->value('id');
        $health = $this->health->forClinic($clinicId);

        return [
            'level' => $health['level'],
            'headline' => $health['headline'],
            'reasons' => array_slice($health['reasons'], 0, 10),
            'lan_urls' => array_slice($health['lan_urls'], 0, 5),
            'snapshot_progress' => EdgePullAgent::snapshotProgress(),
            'pending' => $this->counter->forClinic($clinicId)['pending'],
            'disk_free_percent' => $health['disk_free_percent'],
            'last_backup_at' => $health['last_backup_at']?->toIso8601String(),
            'protocol' => EdgeCloudClient::PROTOCOL,
            'release' => is_file(base_path('RELEASE')) ? trim((string) file_get_contents(base_path('RELEASE'))) : null,
        ];
    }
}
