<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResultFeedback extends Model
{
    protected $table = 'exam_result_feedbacks';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_valid' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function examResult(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class);
    }
}
