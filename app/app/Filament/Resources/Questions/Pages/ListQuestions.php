<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\QuestionResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Pertanyaan',
                'Kelola bank soal ujian tertulis (DPT / E-Test) beserta opsi jawaban.',
                [
                    'Filter Cepat' => 'Gunakan filter untuk menyaring soal per jenis soal atau status aktif.',
                    'Pemeliharaan' => 'Ubah status menjadi nonaktif bila soal sudah usang agar tidak muncul pada ujian baru.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
