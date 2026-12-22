<?php

namespace App\Services\Edge;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/** Status koneksi WAN terakhir yang dilihat Sync Agent. */
class EdgeConnectionState
{
    public function markWan(bool $online): void
    {
        Cache::forever('edge.wan_online', $online);
        Cache::forever('edge.wan_checked_at', now()->toIso8601String());

        if ($online) {
            Cache::forever('edge.wan_contact_at', now()->toIso8601String());
        }
    }

    public function markSynced(): void
    {
        Cache::forever('edge.last_sync_at', now()->toIso8601String());
    }

    public function wanOnline(): ?bool
    {
        return Cache::get('edge.wan_online');
    }

    public function lastSyncedAt(): ?CarbonImmutable
    {
        $value = Cache::get('edge.last_sync_at');

        return $value ? CarbonImmutable::parse($value) : null;
    }

    public function lastContactAt(): ?CarbonImmutable
    {
        $value = Cache::get('edge.wan_contact_at');

        return $value ? CarbonImmutable::parse($value) : null;
    }
}
