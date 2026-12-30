<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'exam_at' => 'datetime',
            'registration_open_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'organizer_institution_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function tukLocation(): BelongsTo
    {
        return $this->belongsTo(TukLocation::class);
    }

    public function hostTukLocation(): BelongsTo
    {
        return $this->belongsTo(TukLocation::class, 'host_tuk_location_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ActivitySession::class);
    }

    public function schemes(): HasMany
    {
        return $this->hasMany(ActivityScheme::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(ActivityRoom::class);
    }

    public function supervisors(): HasMany
    {
        return $this->hasMany(ActivitySupervisor::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class);
    }

    public function changeLogsAsOld(): HasMany
    {
        return $this->hasMany(ActivityChangeLog::class, 'old_activity_id');
    }

    public function changeLogsAsNew(): HasMany
    {
        return $this->hasMany(ActivityChangeLog::class, 'new_activity_id');
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
