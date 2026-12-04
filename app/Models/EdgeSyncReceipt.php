<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['edge_node_id', 'idempotency_key', 'action', 'entity_id', 'outcome', 'response'])]
class EdgeSyncReceipt extends Model
{
    protected function casts(): array
    {
        return ['response' => 'array'];
    }
}
