<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerLoginLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['logged_in_at' => 'datetime'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(InstitutionPic::class, 'pic_id');
    }
}
