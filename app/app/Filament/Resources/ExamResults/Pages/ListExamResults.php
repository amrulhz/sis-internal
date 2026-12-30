<?php

namespace App\Filament\Resources\ExamResults\Pages;

use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExamResults extends ListRecords
{
    protected static string $resource = ExamResultResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Hasil Uji',
                'Kelola nilai ujian, keputusan kelulusan (Kompeten / Belum Kompeten), persetujuan komite, dan transkrip nilai.',
                [
                    'Warna Nilai' => 'Nilai hijau berarti memenuhi standar nilai kelulusan (passing score); merah berarti di bawah standar.',
                    'Perbarui Transkrip' => 'Klik ikon tiga titik (⋮) → Perbarui Transkrip untuk menghitung ulang skor per unit kompetensi dan predikat.',
                    'Anomali Nilai' => 'Aktifkan kolom/filter "Anomali Nilai (>100)" untuk meninjau skor historis dari Odoo yang melebihi 100.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
