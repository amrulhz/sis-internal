<?php

namespace App\Filament\Resources\Activities\RelationManagers;

use App\Models\Invoice;
use App\Support\UiHelper;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Invoice';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'institution:id,name',
                'customer:id,name',
            ]))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(UiHelper::header('No. Invoice', 'Nomor tagihan resmi. Klik untuk menyalin.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('No. invoice disalin')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('institution.name')
                    ->label('Tagihan Kepada')
                    ->state(fn (Invoice $record): string => $record->institution?->name ?? $record->customer?->name ?? '—')
                    ->weight(FontWeight::SemiBold)
                    ->limit(28)
                    ->tooltip(fn (Invoice $record): ?string => $record->institution?->name ?? $record->customer?->name)
                    ->searchable(),
                TextColumn::make('payment_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'perusahaan' => 'Perusahaan',
                        'pribadi' => 'Pribadi',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => $state === 'perusahaan' ? 'info' : 'gray'),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->money('IDR'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'paid' => 'Lunas',
                        'open' => 'Terkirim',
                        'cancelled' => 'Dibatalkan',
                        'draft' => 'Draf',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'paid' => 'success',
                        'open' => 'info',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}
