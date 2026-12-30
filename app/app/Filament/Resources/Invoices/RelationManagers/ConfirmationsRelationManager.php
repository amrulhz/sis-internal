<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Models\PaymentConfirmation;
use App\Services\InvoiceService;
use App\Support\UiHelper;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConfirmationsRelationManager extends RelationManager
{
    protected static string $relationship = 'confirmations';

    protected static ?string $title = 'Konfirmasi Pembayaran';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('paid_at')->label('Tgl Bayar')->dateTime('d M Y H:i'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->money('IDR'),
                TextColumn::make('reference_no')
                    ->label('Referensi')
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—'),
                IconColumn::make('withhold_pph')
                    ->label('PPh')
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'accepted' => 'Diterima',
                        'cancelled' => 'Dibatalkan',
                        'uploaded' => 'Diunggah',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'accepted' => 'success',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->recordActions([
                UiHelper::tableAction('accept', 'Terima', Heroicon::OutlinedCheckCircle, 'success', 'Terima konfirmasi & lunasi invoice')
                    ->visible(fn (PaymentConfirmation $record): bool => $record->status === 'uploaded')
                    ->requiresConfirmation()
                    ->action(function (PaymentConfirmation $record, InvoiceService $service): void {
                        $service->acceptPaymentConfirmation($record);
                        Notification::make()->title('Konfirmasi diterima & invoice lunas.')->success()->send();
                    }),
            ]);
    }
}
