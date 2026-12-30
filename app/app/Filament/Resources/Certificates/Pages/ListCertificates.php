<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCertificates extends ListRecords
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Sertifikat',
                'Daftar sertifikat yang diterbitkan beserta nomor registrasi, skema, status masa berlaku, dan tautan verifikasi QR publik.',
                [
                    'Verifikasi Publik' => 'Klik ikon QR pada baris sertifikat untuk membuka halaman verifikasi publik yang dapat dipindai pihak ketiga.',
                    'Masa Berlaku' => 'Tanggal berlaku berwarna merah menandakan sertifikat sudah melewati masa berlaku.',
                    'Salin Nomor' => 'Klik nomor sertifikat untuk menyalin langsung ke clipboard.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
