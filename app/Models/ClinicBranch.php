<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Database\Factories\ClinicBranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['clinic_id', 'name', 'slug', 'address', 'phone', 'opening_time', 'closing_time', 'is_active'])]
class ClinicBranch extends Model
{
    /** @use HasFactory<ClinicBranchFactory> */
    use HasFactory;

    use Syncable;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $branch): void {
            if (blank($branch->slug)) {
                $branch->slug = static::availableSlug($branch->clinic_id, $branch->name);
            }

            if (blank($branch->code)) {
                $branch->code = static::nextCode($branch->clinic_id);
            }
        });
    }

    /**
     * The next unused branch code of a clinic (C1, C2, ...). It goes into numbers printed by the branch's Edge Node, so it never changes.
     */
    public static function nextCode(int $clinicId): string
    {
        $highest = static::query()->where('clinic_id', $clinicId)->pluck('code')
            ->map(fn (?string $code): int => (int) substr((string) $code, 1))
            ->max() ?? 0;

        return 'C'.($highest + 1);
    }

    /**
     * A slug derived from the name that is not yet used by another branch of the same clinic.
     */
    public static function availableSlug(int $clinicId, string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'cabang', 70, '');
        $slug = $base;

        for ($suffix = 2; static::query()->where('clinic_id', $clinicId)->where('slug', $slug)->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    /**
     * Operating hours as "H:i": the branch's own when set, otherwise the clinic's. Nulls mean no limit is configured.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public function hours(?ClinicSetting $settings): array
    {
        if ($this->opening_time !== null && $this->closing_time !== null) {
            return [substr($this->opening_time, 0, 5), substr($this->closing_time, 0, 5)];
        }

        return $settings === null ? [null, null] : [substr($settings->opening_time, 0, 5), substr($settings->closing_time, 0, 5)];
    }

    /** Whether a session from $start to $end ("H:i") fits inside these hours. */
    public function allowsSession(?ClinicSetting $settings, string $start, string $end): bool
    {
        [$opening, $closing] = $this->hours($settings);

        return $opening === null || (substr($start, 0, 5) >= $opening && substr($end, 0, 5) <= $closing);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function edgeNodes(): HasMany
    {
        return $this->hasMany(EdgeNode::class);
    }

    public function doctorSchedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /** Doctors and receptionists assigned to this branch. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
