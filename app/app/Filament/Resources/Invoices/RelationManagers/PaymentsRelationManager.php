<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Pembayaran';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('paid_at')
                    ->label('Tgl Bayar')
                    ->dateTime('d M Y H:i')
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->money('IDR'),
                TextColumn::make('method')
                    ->label('Metode')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('gateway_transaction_id')
                    ->label('Tx ID')
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('Tx ID disalin')
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'success' => 'Sukses',
                        'fail' => 'Gagal',
                        'pending' => 'Menunggu',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'success' => 'success',
                        'fail' => 'danger',
                        default => 'warning',
                    }),
            ]);
    }
}
