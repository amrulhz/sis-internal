<?php

namespace App\Filament\Resources\ExamBlueprints\Pages;

use App\Filament\Resources\ExamBlueprints\ExamBlueprintResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExamBlueprints extends ListRecords
{
    protected static string $resource = ExamBlueprintResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Skema Uji',
                'Atur blueprint ujian tertulis (DPT / E-Test) per skema sertifikasi.',
                [
                    'Standar Nilai & Durasi' => 'Tentukan batas nilai lulus, durasi jam, serta jumlah soal per sesi.',
                    'Komposisi Aktif' => 'Indikator komposisi aktif diperbarui otomatis saat komposisi soal disetujui.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
