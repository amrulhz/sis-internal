<?php

namespace App\Filament\Resources\ParticipantNotes\Pages;

use App\Filament\Resources\ParticipantNotes\ParticipantNoteResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListParticipantNotes extends ListRecords
{
    protected static string $resource = ParticipantNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Keterangan Peserta (Legacy)',
                'Daftar catatan/placeholder standar bawaan sistem lama untuk menandai kondisi khusus peserta.',
                [
                    'Referensi Lama' => 'Dipakai pada form pendaftaran peserta sebagai opsi keterangan standar.',
                    'Aman Nonaktif' => 'Nonaktifkan entri yang tidak lagi relevan agar riwayat lama tetap utuh.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
