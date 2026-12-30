<?php

namespace App\Filament\Resources\TukLocations\Pages;

use App\Filament\Resources\TukLocations\TukLocationResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTukLocations extends ListRecords
{
    protected static string $resource = TukLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Tempat Uji Kompetensi (TUK)',
                'Master lokasi pelaksanaan ujian beserta kapasitas kuota dan nomor SK.',
                [
                    'Zona Waktu' => 'Gunakan format zona waktu standar seperti Asia/Jakarta, Asia/Makassar, atau Asia/Jayapura.',
                    'Legalitas' => 'Catat nomor SK dan tanggal TUK untuk kebutuhan pelaporan.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
