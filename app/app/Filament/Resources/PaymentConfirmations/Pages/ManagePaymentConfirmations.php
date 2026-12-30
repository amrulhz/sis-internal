<?php

namespace App\Filament\Resources\PaymentConfirmations\Pages;

use App\Filament\Resources\PaymentConfirmations\PaymentConfirmationResource;
use App\Models\PaymentConfirmation;
use App\Support\UiHelper;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManagePaymentConfirmations extends ManageRecords
{
    protected static string $resource = PaymentConfirmationResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'uploaded' => Tab::make('Menunggu Verifikasi')
                ->badge(fn (): ?int => PaymentConfirmation::query()->where('status', 'uploaded')->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'uploaded')),
            'accepted' => Tab::make('Diterima')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'accepted')),
            'cancelled' => Tab::make('Dibatalkan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'cancelled')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Konfirmasi Pembayaran',
                'Verifikasi bukti transfer pembayaran yang diunggah oleh peserta atau PIC institusi.',
                [
                    'Menunggu Verifikasi' => 'Gunakan tab Menunggu Verifikasi untuk memproses bukti bayar berstatus Diunggah.',
                    'Penerimaan' => 'Saat dikonfirmasi diterima, sistem memperbarui status invoice dan mencatat riwayat pembayaran.',
                ],
            ),
        ];
    }
}
