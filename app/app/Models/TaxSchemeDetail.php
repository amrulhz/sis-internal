<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxSchemeDetail extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function taxScheme(): BelongsTo
    {
        return $this->belongsTo(TaxScheme::class);
    }
}
