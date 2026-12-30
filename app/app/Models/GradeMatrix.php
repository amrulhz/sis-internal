<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeMatrix extends Model
{
    protected $guarded = ['id'];

    public function grades(): HasMany
    {
        return $this->hasMany(GradeMatrixGrade::class);
    }

    public function predicates(): HasMany
    {
        return $this->hasMany(GradeMatrixPredicate::class);
    }
}
