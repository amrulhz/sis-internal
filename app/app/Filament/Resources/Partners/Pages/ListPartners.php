<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Resources\Partners\PartnerResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartners extends ListRecords
{
    protected static string $resource = PartnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Peserta & Kontak',
                'Master data seluruh Asesi (peserta uji), Asesor (penguji), dan Tenaga Ahli. Gunakan kolom pencarian untuk mencari berdasarkan NIA, nama, atau email.',
                [
                    'Akun Portal' => 'Seluruh akun hasil migrasi dan impor Excel dikunci demi keamanan (Wajib Reset). Klik menu kunci (⋮) → Setel Password atau Kirim Link Aktivasi.',
                    'Perbaikan Data Anomali' => 'Untuk peserta dari pemulihan November 2026 dengan email/NIK bermasalah, cari NIA dari laporan anomali lalu lengkapi profilnya.',
                    'Filter Cepat' => 'Gunakan filter Institusi atau Status Akun Portal untuk menemukan kelompok peserta tertentu.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
