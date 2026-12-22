<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['clinic_id', 'name', 'description', 'price', 'duration_minutes', 'is_active', 'allows_patient_deposit'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    use Syncable;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'allows_patient_deposit' => 'boolean',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(Doctor::class);
    }

    /** No rows means the service is offered at every branch. */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(ClinicBranch::class);
    }

    /** A null branch is a legacy schedule without one, so no branch limit applies. */
    public function isOfferedAt(?int $branchId): bool
    {
        return $branchId === null
            || ! $this->branches()->exists()
            || $this->branches()->whereKey($branchId)->exists();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
