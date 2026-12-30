<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Certificate extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function (Certificate $certificate): void {
            if (empty($certificate->verification_token)) {
                $certificate->verification_token = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'exam_at' => 'datetime',
            'sk_date' => 'date',
            'expires_at' => 'date',
            'has_date_anomaly' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function examResult(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function certificationScheme(): BelongsTo
    {
        return $this->belongsTo(CertificationScheme::class);
    }

    public function fieldOfTest(): BelongsTo
    {
        return $this->belongsTo(FieldOfTest::class);
    }

    /**
     * Public-safe representation (never exposes NIK, email, DOB, mother_name, phone, or NPWP).
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'code' => $this->code,
            'reg_number' => $this->reg_number,
            'holder_name' => $this->partner?->name,
            'holder_nia' => $this->partner?->nia,
            'institution' => $this->institution?->name,
            'certification_scheme' => $this->certificationScheme?->name,
            'field_of_test' => $this->fieldOfTest?->name,
            'certificate_type' => $this->certificate_type,
            'exam_at' => $this->exam_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toDateString(),
            'status' => $this->status,
            'verification_token' => $this->verification_token,
        ];
    }
}
