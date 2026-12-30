<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActivityParticipant extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'scheme_priority' => 'integer',
            'is_fast_track' => 'boolean',
            'is_e_test' => 'boolean',
            'is_dpt' => 'boolean',
            'is_being_taken' => 'boolean',
            'is_taken' => 'boolean',
            'is_valid' => 'boolean',
            'is_invoiced' => 'boolean',
            'assessor_1_notified' => 'boolean',
            'assessor_2_notified' => 'boolean',
            'expert_notified' => 'boolean',
            'sector' => 'integer',
            'exam_date' => 'date',
            'has_date_anomaly' => 'boolean',
            'session_start_time' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ActivityParticipant $participant): void {
            $schemeChanged = ! $participant->exists || $participant->isDirty('activity_scheme_id');
            $dptMethodChanged = ! $participant->exists || $participant->isDirty('dpt_method');

            if ($participant->activity_scheme_id !== null && ($schemeChanged || $participant->certification_scheme_id === null)) {
                $scheme = ActivityScheme::query()
                    ->with(['certificationScheme:id,priority,field_of_test_id', 'testMethod:id,code,name'])
                    ->find($participant->activity_scheme_id);

                if ($scheme !== null) {
                    $participant->certification_scheme_id = $scheme->certification_scheme_id;
                    $participant->field_of_test_id = $scheme->field_of_test_id ?? $scheme->certificationScheme?->field_of_test_id;
                    $participant->test_method_id = $scheme->test_method_id;
                    $participant->scheme_priority = (int) ($scheme->certificationScheme?->priority ?? 0);

                    $methodCode = strtoupper((string) ($scheme->testMethod?->code ?? ''));
                    $methodName = (string) ($scheme->testMethod?->name ?? '');

                    if ($schemeChanged) {
                        $participant->is_e_test = ($methodCode === 'ETS' || strcasecmp($methodName, 'E-Test') === 0);
                    }
                    if (($schemeChanged || $dptMethodChanged) && ! $participant->isDirty('is_dpt')) {
                        if (filled($participant->dpt_method) || $methodCode === 'TLS') {
                            $participant->is_dpt = true;
                        }
                    }
                }
            } elseif ($dptMethodChanged && filled($participant->dpt_method) && ! $participant->isDirty('is_dpt')) {
                $participant->is_dpt = true;
            }

            if ($participant->activity_id !== null && (! $participant->exists || $participant->isDirty('activity_id') || $participant->exam_date === null || blank($participant->tuk_timezone))) {
                $activity = Activity::query()->with('tukLocation:id,timezone')->find($participant->activity_id);
                if ($activity !== null) {
                    if ($participant->exam_date === null && $activity->exam_at !== null) {
                        $participant->exam_date = $activity->exam_at->toDateString();
                    }
                    if (blank($participant->tuk_timezone)) {
                        $participant->tuk_timezone = $activity->tukLocation?->timezone;
                    }
                }
            }

            if ($participant->activity_session_id !== null && (! $participant->exists || $participant->isDirty('activity_session_id') || $participant->session_start_time === null)) {
                $participant->session_start_time = ActivitySession::query()
                    ->whereKey($participant->activity_session_id)
                    ->value('start_time');
            }

            if ($participant->partner_id !== null && $participant->institution_id === null) {
                $participant->institution_id = Partner::query()
                    ->whereKey($participant->partner_id)
                    ->value('institution_id');
            }
        });
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class, 'activity_session_id');
    }

    public function activityScheme(): BelongsTo
    {
        return $this->belongsTo(ActivityScheme::class);
    }

    public function certificationScheme(): BelongsTo
    {
        return $this->belongsTo(CertificationScheme::class);
    }

    public function fieldOfTest(): BelongsTo
    {
        return $this->belongsTo(FieldOfTest::class);
    }

    public function testMethod(): BelongsTo
    {
        return $this->belongsTo(TestMethod::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ActivityRoom::class, 'activity_room_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(ActivitySupervisor::class, 'supervisor_id');
    }

    public function verifiedBySupervisor(): BelongsTo
    {
        return $this->belongsTo(ActivitySupervisor::class, 'verified_by_supervisor_id');
    }

    public function validatedBySupervisor(): BelongsTo
    {
        return $this->belongsTo(ActivitySupervisor::class, 'validated_by_supervisor_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function registeredByInstitution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'registered_by_institution_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(InstitutionPic::class, 'pic_id');
    }

    public function assessor1(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assessor_1_id');
    }

    public function assessor2(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assessor_2_id');
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'expert_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'reviewer_id');
    }

    public function participantNote(): BelongsTo
    {
        return $this->belongsTo(ParticipantNote::class);
    }

    public function examResult(): HasOne
    {
        return $this->hasOne(ExamResult::class);
    }
}
