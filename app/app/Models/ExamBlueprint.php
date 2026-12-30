<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamBlueprint extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'duration_hours' => 'float',
            'standard_score' => 'float',
            'min_questions' => 'integer',
            'questions_per_session' => 'integer',
            'randomize_questions' => 'boolean',
            'randomize_answers' => 'boolean',
            'has_active_composition' => 'boolean',
            'sector' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function certificationScheme(): BelongsTo
    {
        return $this->belongsTo(CertificationScheme::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function compositions(): HasMany
    {
        return $this->hasMany(ExamComposition::class);
    }

    public function activeComposition(): HasOne
    {
        return $this->hasOne(ExamComposition::class)->where('is_active', true)->where('status', 'approved');
    }

    public function passingScores(): HasMany
    {
        return $this->hasMany(PassingScore::class);
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }
}
