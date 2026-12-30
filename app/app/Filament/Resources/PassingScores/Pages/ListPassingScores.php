<?php

namespace App\Filament\Resources\PassingScores\Pages;

use App\Filament\Resources\PassingScores\PassingScoreResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPassingScores extends ListRecords
{
    protected static string $resource = PassingScoreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Override Standar Nilai',
                'Tetapkan pengecualian batas nilai lulus untuk institusi atau skema tertentu.',
                [
                    'Prioritas Aturan' => 'Override berlaku di atas standar nilai bawaan pada Skema Uji.',
                    'Masa Berlaku' => 'Periksa kembali status aktif agar override lama tidak memengaruhi ujian baru.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
