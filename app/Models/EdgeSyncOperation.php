<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['clinic_id', 'user_id', 'idempotency_key', 'entity_type', 'entity_id', 'action', 'payload', 'base_status', 'target_status', 'status', 'attempts', 'last_error', 'cloud_status', 'available_at', 'sending_started_at', 'synced_at', 'resolution', 'resolved_at', 'resolved_by'])]
class EdgeSyncOperation extends Model
{
    public const PENDING = 'PENDING';

    public const SENDING = 'SENDING';

    public const SYNCED = 'SYNCED';

    public const CONFLICT = 'CONFLICT';

    public const FAILED = 'FAILED';

    public const RESOLVED = 'RESOLVED';

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'available_at' => 'datetime',
            'sending_started_at' => 'datetime',
            'synced_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(Queue::class, 'entity_id');
    }
}
