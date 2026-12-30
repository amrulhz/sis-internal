<?php

namespace App\Filament\Resources\FieldOfTests\Pages;

use App\Filament\Resources\FieldOfTests\FieldOfTestResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ListFieldOfTests extends ManageRecords
{
    protected static string $resource = FieldOfTestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Bidang Uji',
                'Master pengelompokan bidang kompetensi untuk skema sertifikasi dan penagihan.',
                [
                    'Penggunaan' => 'Bidang uji digunakan sebagai acuan pengelompokan item pada invoice dan laporan.',
                    'Kode Singkat' => 'Jaga kode tetap konsisten karena tampil sebagai badge di tabel operasional.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
