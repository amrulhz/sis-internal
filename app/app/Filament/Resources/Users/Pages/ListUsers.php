<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Pengguna Admin',
                'Kelola akun internal yang memiliki akses ke panel administrasi (/admin).',
                [
                    'Reset Password Admin' => 'Klik ikon kunci pada baris pengguna untuk menetapkan password baru (minimal 8 karakter).',
                    'Peran & Keamanan' => 'Pastikan setiap staf diberi peran sesuai tugasnya. Anda tidak dapat menonaktifkan akun yang sedang dipakai.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
