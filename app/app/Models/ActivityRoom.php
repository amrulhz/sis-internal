<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityRoom extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'scheme_priority' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ActivityRoom $room): void {
            if ($room->activity_scheme_id !== null && (! $room->exists || $room->isDirty('activity_scheme_id') || $room->activity_session_id === null)) {
                $scheme = ActivityScheme::query()
                    ->with('certificationScheme:id,priority')
                    ->find($room->activity_scheme_id);

                if ($scheme !== null) {
                    $room->activity_session_id = $scheme->activity_session_id;
                    if ($scheme->certificationScheme !== null) {
                        $room->scheme_priority = (int) $scheme->certificationScheme->priority;
                    }
                }
            }
        });
    }

    public function getDisplayNameAttribute(): string
    {
        $roomName = $this->tukRoom?->name ?? 'Ruang #'.$this->id;
        $schemeCode = $this->activityScheme?->code;

        return filled($schemeCode) ? "{$roomName} ({$schemeCode})" : $roomName;
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class, 'activity_session_id');
    }

    public function activityScheme(): BelongsTo
    {
        return $this->belongsTo(ActivityScheme::class);
    }

    public function tukRoom(): BelongsTo
    {
        return $this->belongsTo(TukRoom::class);
    }

    public function supervisors(): HasMany
    {
        return $this->hasMany(ActivitySupervisor::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class);
    }
}
