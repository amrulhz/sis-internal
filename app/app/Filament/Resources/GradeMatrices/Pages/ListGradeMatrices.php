<?php

namespace App\Filament\Resources\GradeMatrices\Pages;

use App\Filament\Resources\GradeMatrices\GradeMatrixResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGradeMatrices extends ListRecords
{
    protected static string $resource = GradeMatrixResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Matrix Nilai',
                'Aturan konversi rentang nilai menjadi predikat kelulusan atau grade.',
                [
                    'Rentang Nilai' => 'Pastikan rentang batas bawah dan batas atas tidak saling tumpang tindih.',
                    'Evaluasi' => 'Digunakan untuk menentukan predikat pada hasil uji peserta.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
