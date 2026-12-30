<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use App\Models\Activity;
use App\Services\ActivitySeatAllocationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditActivity extends EditRecord
{
    protected static string $resource = ActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('allocate_seats')
                ->label('Alokasi Kursi & Pengawas')
                ->icon('heroicon-o-squares-2x2')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Alokasi Kursi & Pengawas Otomatis')
                ->modalDescription('Nomor kursi, ruang, dan pengawas seluruh peserta aktif pada kegiatan ini akan diatur ulang berdasarkan prioritas skema dan nama peserta.')
                ->action(function (Activity $record, ActivitySeatAllocationService $service): void {
                    $result = $service->allocate($record);
                    Notification::make()
                        ->title('Alokasi Kursi Selesai')
                        ->body("Dialokasikan: {$result['allocated']} peserta, belum kebagian ruang: {$result['unallocated']} ({$result['sessions_processed']} sesi).")
                        ->success()
                        ->send();
                }),
            Action::make('approve')
                ->label('Setujui')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (Activity $record): bool => $record->status === 'draft')
                ->requiresConfirmation()
                ->action(function (Activity $record): void {
                    $record->update(['status' => 'approved']);
                    Notification::make()->title('Kegiatan disetujui.')->success()->send();
                }),
            Action::make('cancel')
                ->label('Batalkan')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (Activity $record): bool => $record->status !== 'cancelled')
                ->requiresConfirmation()
                ->action(function (Activity $record): void {
                    $record->update(['status' => 'cancelled']);
                    Notification::make()->title('Kegiatan dibatalkan.')->warning()->send();
                }),
        ];
    }
}
