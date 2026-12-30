<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionOption extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (QuestionOption $option): void {
            if ($option->question_id === null) {
                return;
            }

            $blueprintId = Question::query()->whereKey($option->question_id)->value('exam_blueprint_id');
            if ($blueprintId !== null) {
                ExamBlueprint::query()
                    ->whereKey($blueprintId)
                    ->where('status', '!=', 'draft')
                    ->update(['status' => 'draft']);
            }
        });
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
