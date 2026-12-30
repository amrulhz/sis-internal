<?php

namespace App\Filament\Resources\WhatsAppIntegrations\Pages;

use App\Filament\Resources\WhatsAppIntegrations\WhatsAppIntegrationResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWhatsAppIntegrations extends ListRecords
{
    protected static string $resource = WhatsAppIntegrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Integrasi WhatsApp',
                'Konfigurasi koneksi layanan pesan WhatsApp untuk pengiriman notifikasi.',
                [
                    'Keamanan Kredensial' => 'Pastikan token/API key hanya dikelola admin yang berwenang.',
                    'Status' => 'Nonaktifkan integrasi sementara bila sedang pemeliharaan agar antrean tidak gagal berulang.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
