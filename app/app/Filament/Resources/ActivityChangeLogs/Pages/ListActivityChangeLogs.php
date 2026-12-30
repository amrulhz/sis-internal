<?php

namespace App\Filament\Resources\ActivityChangeLogs\Pages;

use App\Filament\Resources\ActivityChangeLogs\ActivityChangeLogResource;
use App\Support\UiHelper;
use Filament\Resources\Pages\ListRecords;

class ListActivityChangeLogs extends ListRecords
{
    protected static string $resource = ActivityChangeLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Log Cancel / Reschedule',
                'Riwayat perubahan jadwal maupun pembatalan keikutsertaan peserta.',
                [
                    'Audit Trail' => 'Catatan ini bersifat baca-saja untuk kebutuhan pelacakan operasional.',
                    'Filter Status' => 'Gunakan filter untuk membedakan pembatalan dan reschedule.',
                ],
            ),
        ];
    }
}
