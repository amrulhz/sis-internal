<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ExamResult extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function (ExamResult $result): void {
            if (empty($result->verification_token)) {
                $result->verification_token = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'standard_score' => 'float',
            'total_correct' => 'integer',
            'total_wrong' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'is_approved' => 'boolean',
            'is_visible' => 'boolean',
            'is_fast_track' => 'boolean',
            'is_dpt' => 'boolean',
            'has_score_anomaly' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Public-safe representation (never exposes NIK, email, DOB, mother_name, phone, or NPWP).
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'holder_name' => $this->partner?->name,
            'holder_nia' => $this->partner?->nia,
            'institution' => $this->institution?->name,
            'activity' => $this->activity?->name,
            'certification_scheme' => $this->certificationScheme?->name,
            'score' => $this->is_visible ? $this->score : null,
            'standard_score' => $this->is_visible ? $this->standard_score : null,
            'status' => $this->status,
            'is_approved' => $this->is_approved,
            'finished_at' => $this->finished_at?->toIso8601String(),
            'verification_token' => $this->verification_token,
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function activityParticipant(): BelongsTo
    {
        return $this->belongsTo(ActivityParticipant::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function certificationScheme(): BelongsTo
    {
        return $this->belongsTo(CertificationScheme::class);
    }

    public function examBlueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class);
    }

    public function passingScore(): BelongsTo
    {
        return $this->belongsTo(PassingScore::class);
    }

    public function assessor1(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assessor_1_id');
    }

    public function assessor2(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assessor_2_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'reviewer_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamResultAnswer::class);
    }

    public function transcript(): HasOne
    {
        return $this->hasOne(GradeTranscript::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(ExamResultFeedback::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
