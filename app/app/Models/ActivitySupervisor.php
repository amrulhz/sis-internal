<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivitySupervisor extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'max_participants' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ActivitySupervisor $supervisor): void {
            foreach ([1, 2, 3] as $slot) {
                $col = "auth_code_{$slot}";
                if (blank($supervisor->{$col})) {
                    $supervisor->{$col} = static::generateUniqueAuthCode($slot);
                }
            }
        });
    }

    /**
     * Generates YY-NNNNNN auth code checked against the matching slot column
     * (fixes the legacy Odoo bug where slot 3 checked slot 2).
     */
    public static function generateUniqueAuthCode(int $slot): string
    {
        $column = "auth_code_{$slot}";
        $yearPrefix = now()->format('y');

        do {
            $code = sprintf('%s-%06d', $yearPrefix, random_int(100000, 999999));
        } while (static::query()->where($column, $code)->exists());

        return $code;
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ActivityRoom::class, 'activity_room_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class, 'supervisor_id');
    }

    public function verifiedParticipants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class, 'verified_by_supervisor_id');
    }

    public function validatedParticipants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class, 'validated_by_supervisor_id');
    }
}
