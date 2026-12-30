<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamCompositionLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['question_count' => 'integer'];
    }

    public function composition(): BelongsTo
    {
        return $this->belongsTo(ExamComposition::class, 'exam_composition_id');
    }

    public function competencyUnit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class);
    }

    public function questionType(): BelongsTo
    {
        return $this->belongsTo(QuestionType::class);
    }
}
