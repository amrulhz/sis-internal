<?php

namespace App\Filament\Resources\CertificationSchemes\Pages;

use App\Filament\Resources\CertificationSchemes\CertificationSchemeResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCertificationSchemes extends ListRecords
{
    protected static string $resource = CertificationSchemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Skema Sertifikasi',
                'Master daftar skema sertifikasi beserta level KKNI dan bidang uji.',
                [
                    'Klasifikasi' => 'Tandai apakah skema berlaku untuk Konvensional, Syariah, atau jalur Fast Track.',
                    'Aktif/Nonaktif' => 'Nonaktifkan skema lama agar tidak dipilih pada kegiatan baru tanpa menghapus histori.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
