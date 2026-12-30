<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassingScore extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'standard_score' => 'float',
            'start_date' => 'date',
            'end_date' => 'date',
            'show_result' => 'boolean',
            'confirmed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function examBlueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class);
    }
}
