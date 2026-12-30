<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeMatrixPredicate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'min_score' => 'float',
            'max_score' => 'float',
        ];
    }

    public function matrix(): BelongsTo
    {
        return $this->belongsTo(GradeMatrix::class, 'grade_matrix_id');
    }
}
