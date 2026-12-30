<?php

namespace App\Filament\Resources\Institutions\Pages;

use App\Filament\Resources\Institutions\InstitutionResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInstitutions extends ListRecords
{
    protected static string $resource = InstitutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Institusi',
                'Master data bank, lembaga keuangan, dan perusahaan mitra beserta konfigurasi skema pajak dan daftar PIC-nya.',
                [
                    'Skema Pajak Default' => 'Digunakan otomatis saat membuat invoice untuk institusi terkait.',
                    'Kelola PIC' => 'Buka halaman edit institusi untuk melihat dan mengelola akun PIC pada tab relation manager.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
