<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeTranscriptQuestionType extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }

    public function transcript(): BelongsTo
    {
        return $this->belongsTo(GradeTranscript::class, 'grade_transcript_id');
    }

    public function questionType(): BelongsTo
    {
        return $this->belongsTo(QuestionType::class);
    }
}
