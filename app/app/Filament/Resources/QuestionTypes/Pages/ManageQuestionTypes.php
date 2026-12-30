<?php

namespace App\Filament\Resources\QuestionTypes\Pages;

use App\Filament\Resources\QuestionTypes\QuestionTypeResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageQuestionTypes extends ManageRecords
{
    protected static string $resource = QuestionTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Jenis Soal',
                'Master tipe/kategori soal yang dipakai pada bank soal dan komposisi ujian.',
                [
                    'Konsistensi' => 'Gunakan nama jenis soal yang ringkas agar mudah dipetakan di komposisi soal.',
                    'Status Aktif' => 'Nonaktifkan tipe yang sudah tidak dipakai tanpa menghapus soal historis.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
