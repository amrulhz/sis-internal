<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeTranscript extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['overall_score' => 'float'];
    }

    public function examResult(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class);
    }

    public function examBlueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class);
    }

    public function unitScores(): HasMany
    {
        return $this->hasMany(GradeTranscriptUnit::class);
    }

    public function questionTypeScores(): HasMany
    {
        return $this->hasMany(GradeTranscriptQuestionType::class);
    }
}
