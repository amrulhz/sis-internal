<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamComposition extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'confirmed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function examBlueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ExamCompositionLine::class);
    }
}
