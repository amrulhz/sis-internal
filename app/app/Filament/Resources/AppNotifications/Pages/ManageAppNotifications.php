<?php

namespace App\Filament\Resources\AppNotifications\Pages;

use App\Filament\Resources\AppNotifications\AppNotificationResource;
use App\Support\UiHelper;
use Filament\Resources\Pages\ManageRecords;

class ManageAppNotifications extends ManageRecords
{
    protected static string $resource = AppNotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Notifikasi Aplikasi',
                'Pantau notifikasi sistem yang dikirim ke pengguna maupun peserta.',
                [
                    'Status Baca' => 'Gunakan filter status untuk meninjau notifikasi yang belum dibaca.',
                    'Detail Pesan' => 'Klik aksi baris untuk melihat isi pesan lengkap bila tersedia.',
                ],
            ),
        ];
    }
}
