<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalPasswordReset extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
