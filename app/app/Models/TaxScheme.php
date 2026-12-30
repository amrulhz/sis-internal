<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxScheme extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function details(): HasMany
    {
        return $this->hasMany(TaxSchemeDetail::class);
    }

    public function activeRate(string $code): float
    {
        $detail = $this->details->first(
            fn (TaxSchemeDetail $d) => $d->is_active && strtolower($d->code) === strtolower($code)
        );

        return (float) ($detail?->rate_percent ?? 0);
    }
}
