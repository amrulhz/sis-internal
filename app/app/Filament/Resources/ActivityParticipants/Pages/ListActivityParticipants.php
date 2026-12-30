<?php

namespace App\Filament\Resources\ActivityParticipants\Pages;

use App\Filament\Resources\ActivityParticipants\ActivityParticipantResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListActivityParticipants extends ListRecords
{
    protected static string $resource = ActivityParticipantResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'registered' => Tab::make('Terdaftar')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'registered')),
            'approved' => Tab::make('Disetujui')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'approved')),
            'attend' => Tab::make('Hadir')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'attend')),
            'cancelled' => Tab::make('Dibatalkan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'cancelled')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Peserta Kegiatan',
                'Daftar seluruh pendaftaran peserta pada setiap kegiatan uji kompetensi dan refreshment.',
                [
                    'Aksi Cepat (⋮)' => 'Gunakan menu titik tiga (⋮) pada tiap baris untuk Setujui, Tandai Hadir, Reschedule, atau Batalkan peserta.',
                    'Pendaftaran Rekonstruksi' => 'Baris dengan metode "Rekonstruksi (Belum Tercatat)" berasal dari pemulihan Excel Nov 2026 dan berstatus default Terdaftar.',
                    'Salin NIA' => 'Klik langsung nomor NIA pada kolom pertama untuk menyalinnya ke clipboard.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
