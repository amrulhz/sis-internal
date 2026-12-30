<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Legacy rule: editing/creating a question resets its blueprint to draft for re-approval.
        static::saved(function (Question $question): void {
            if ($question->exam_blueprint_id !== null) {
                ExamBlueprint::query()
                    ->whereKey($question->exam_blueprint_id)
                    ->where('status', '!=', 'draft')
                    ->update(['status' => 'draft']);
            }
        });
    }

    public function examBlueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class);
    }

    public function questionType(): BelongsTo
    {
        return $this->belongsTo(QuestionType::class);
    }

    public function competencyUnit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
    }
}
