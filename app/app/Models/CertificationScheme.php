<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificationScheme extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_conventional' => 'boolean',
            'is_syariah' => 'boolean',
            'is_fast_track' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function fieldOfTest(): BelongsTo
    {
        return $this->belongsTo(FieldOfTest::class);
    }

    public function kkniLevel(): BelongsTo
    {
        return $this->belongsTo(KkniLevel::class);
    }

    public function competencyUnits(): HasMany
    {
        return $this->hasMany(CompetencyUnit::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function activitySchemes(): HasMany
    {
        return $this->hasMany(ActivityScheme::class);
    }

    public function activityParticipants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class);
    }

    public function examBlueprints(): HasMany
    {
        return $this->hasMany(ExamBlueprint::class);
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }
}
