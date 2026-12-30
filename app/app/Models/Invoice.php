<?php

namespace App\Models;

use App\Support\IndonesianTerbilang;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'discount_amount' => 'float',
            'admin_fee' => 'float',
            'tax_base_amount' => 'float',
            'ppn_rate' => 'float',
            'ppn_amount' => 'float',
            'pph_rate' => 'float',
            'pph_amount' => 'float',
            'total_amount' => 'float',
            'net_received_amount' => 'float',
            'approval_limit' => 'float',
            'is_batch_fee' => 'boolean',
            'sent_count' => 'integer',
            'exam_at' => 'datetime',
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'last_sent_at' => 'datetime',
        ];
    }

    protected function terbilang(): Attribute
    {
        return Attribute::get(fn (): string => IndonesianTerbilang::convert((float) $this->total_amount));
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class, 'activity_session_id');
    }

    public function fieldOfTest(): BelongsTo
    {
        return $this->belongsTo(FieldOfTest::class);
    }

    public function certificationScheme(): BelongsTo
    {
        return $this->belongsTo(CertificationScheme::class);
    }

    public function tukLocation(): BelongsTo
    {
        return $this->belongsTo(TukLocation::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_partner_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(InstitutionPic::class, 'pic_id');
    }

    public function taxScheme(): BelongsTo
    {
        return $this->belongsTo(TaxScheme::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(InvoiceParticipant::class);
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(PaymentConfirmation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
