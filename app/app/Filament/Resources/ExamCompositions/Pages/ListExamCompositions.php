<?php

namespace App\Filament\Resources\ExamCompositions\Pages;

use App\Filament\Resources\ExamCompositions\ExamCompositionResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExamCompositions extends ListRecords
{
    protected static string $resource = ExamCompositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Komposisi Soal',
                'Susun proporsi soal berdasarkan kategori atau topik untuk setiap skema uji.',
                [
                    'Kesesuaian Jumlah' => 'Pastikan total soal pada komposisi memenuhi kebutuhan per sesi pada Skema Uji.',
                    'Status' => 'Hanya komposisi yang aktif yang digunakan saat paket soal dibangkitkan.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
