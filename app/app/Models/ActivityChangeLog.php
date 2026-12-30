<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityChangeLog extends Model
{
    protected $guarded = ['id'];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function oldActivity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'old_activity_id');
    }

    public function newActivity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'new_activity_id');
    }

    public function oldSession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class, 'old_session_id');
    }

    public function newSession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class, 'new_session_id');
    }

    public function certificationScheme(): BelongsTo
    {
        return $this->belongsTo(CertificationScheme::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }
}
