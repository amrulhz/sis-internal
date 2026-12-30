<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'approved' => Tab::make('Disetujui')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'approved')),
            'draft' => Tab::make('Draf')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'draft')),
            'reconstructed' => Tab::make('Rekonstruksi Excel')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('name', 'ilike', '[REKONSTRUKSI EXCEL]%')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Halaman Kegiatan',
                'Kelola jadwal ujian kompetensi dan refreshment/sertifikasi ulang beserta sesi, skema, ruang, pengawas, dan pesertanya.',
                [
                    'Rekonstruksi Excel Nov 2026' => '18 kegiatan berlabel [REKONSTRUKSI EXCEL] adalah penampung pendaftaran peserta 10–30 Nov 2026 hasil pemulihan file Excel. Gunakan tab "Rekonstruksi Excel" untuk menampilkannya.',
                    'Alokasi Kursi & Pengawas' => 'Klik ikon tiga titik (⋮) → Alokasi Kursi untuk membagi ruang, nomor kursi, dan pengawas secara otomatis.',
                    'Filter & Kolom' => 'Arahkan kursor atau klik ikon (?) pada judul kolom untuk melihat penjelasan singkat.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
