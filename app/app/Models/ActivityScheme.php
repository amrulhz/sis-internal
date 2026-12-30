<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ActivityScheme extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function (ActivityScheme $scheme): void {
            if ($scheme->field_of_test_id === null && $scheme->certification_scheme_id !== null) {
                $scheme->field_of_test_id = CertificationScheme::query()
                    ->whereKey($scheme->certification_scheme_id)
                    ->value('field_of_test_id');
            }

            if (blank($scheme->code) && $scheme->certification_scheme_id && $scheme->test_method_id && $scheme->activity_session_id) {
                $schemeName = CertificationScheme::query()->whereKey($scheme->certification_scheme_id)->value('name');
                $methodName = TestMethod::query()->whereKey($scheme->test_method_id)->value('name');
                $sessionName = ActivitySession::query()->whereKey($scheme->activity_session_id)->value('name');
                $scheme->code = Str::limit(implode('-', array_filter([$schemeName, $methodName, $sessionName])), 255, '');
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

    public function rooms(): HasMany
    {
        return $this->hasMany(ActivityRoom::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class);
    }
}
