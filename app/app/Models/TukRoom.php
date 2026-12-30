<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TukRoom extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function tukLocation(): BelongsTo
    {
        return $this->belongsTo(TukLocation::class);
    }

    public function activityRooms(): HasMany
    {
        return $this->hasMany(ActivityRoom::class);
    }
}
