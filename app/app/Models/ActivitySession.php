<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivitySession extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_time' => 'float',
            'end_time' => 'float',
            'quota' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ActivitySession $session): void {
            $shouldRegenerate = blank($session->name)
                || ($session->isDirty(['code', 'start_time', 'end_time']) && ! $session->isDirty('name'));

            if ($shouldRegenerate && filled($session->code)) {
                $start = static::formatFloatTime($session->start_time);
                $end = static::formatFloatTime($session->end_time);
                $session->name = "Sesi {$session->code} ({$start} - {$end})";
            }
        });
    }

    public static function formatFloatTime(?float $hours): string
    {
        if ($hours === null) {
            return '00:00';
        }

        if ($hours < 0 || $hours > 24) {
            return sprintf('%.2f', $hours);
        }

        $totalMinutes = (int) round($hours * 60);
        $h = intdiv($totalMinutes, 60);
        $m = $totalMinutes % 60;

        return sprintf('%02d:%02d', $h, $m);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function assessor1(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assessor_1_id');
    }

    public function assessor2(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assessor_2_id');
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'expert_id');
    }

    public function schemes(): HasMany
    {
        return $this->hasMany(ActivityScheme::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(ActivityRoom::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class);
    }
}
