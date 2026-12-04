<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['clinic_id', 'queue_id', 'user_id', 'idempotency_key', 'action', 'response_message'])]
class QueueActionRequest extends Model {}
