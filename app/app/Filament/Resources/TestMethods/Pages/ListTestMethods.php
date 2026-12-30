<?php

namespace App\Filament\Resources\TestMethods\Pages;

use App\Filament\Resources\TestMethods\TestMethodResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ListTestMethods extends ManageRecords
{
    protected static string $resource = TestMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Metode Uji',
                'Master metode pelaksanaan uji kompetensi seperti E-Test, Portofolio, atau Wawancara.',
                [
                    'Kode Metode' => 'Kode singkat tampil pada label skema kegiatan dan tabel peserta.',
                    'Status' => 'Pastikan hanya metode yang masih berjalan yang berstatus aktif.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
