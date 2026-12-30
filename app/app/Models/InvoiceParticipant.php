<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceParticipant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fee' => 'float',
            'exam_date' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function activityParticipant(): BelongsTo
    {
        return $this->belongsTo(ActivityParticipant::class);
    }

    public function certificationScheme(): BelongsTo
    {
        return $this->belongsTo(CertificationScheme::class);
    }
}
