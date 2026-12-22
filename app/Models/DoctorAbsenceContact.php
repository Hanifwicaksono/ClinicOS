<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['doctor_absence_id', 'appointment_id', 'actor_user_id', 'request_id', 'note'])]
class DoctorAbsenceContact extends Model
{
    use Syncable;
}
