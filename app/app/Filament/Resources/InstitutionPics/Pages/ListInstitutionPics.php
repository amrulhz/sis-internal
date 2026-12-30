<?php

namespace App\Filament\Resources\InstitutionPics\Pages;

use App\Filament\Resources\InstitutionPics\InstitutionPicResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInstitutionPics extends ListRecords
{
    protected static string $resource = InstitutionPicResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan PIC Institusi',
                'Kelola kontak Person In Charge (PIC) dari bank dan perusahaan mitra yang dapat login ke Portal PIC (/portal).',
                [
                    'Manajemen Akun Portal' => 'Klik ikon kunci pada baris PIC untuk menyetel password sementara, mengirim link aktivasi satu kali, atau memaksa reset password.',
                    'Isolasi Data Institusi' => 'Setiap PIC hanya dapat melihat pegawai, kegiatan, hasil uji, sertifikat, dan invoice milik institusinya sendiri.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
