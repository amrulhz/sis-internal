<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsAppIntegration extends Model
{
    protected $table = 'whatsapp_integrations';

    protected $guarded = ['id'];

    protected $hidden = ['app_id', 'app_key', 'webhook_secret'];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'endpoints' => 'array',
            'app_id' => 'encrypted',
            'app_key' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Properly chooses sandbox_url vs production_url (fixes legacy Odoo bug that always used main_url).
     */
    public function resolveBaseUrl(): string
    {
        $url = $this->mode === 'production' ? $this->production_url : $this->sandbox_url;

        return rtrim((string) ($url ?: ''), '/');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'whatsapp_integration_id');
    }
}
