<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TukLocation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tuk_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(TukRoom::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }
}
