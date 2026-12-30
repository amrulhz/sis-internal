<?php

namespace App\Filament\Resources\Institutions\RelationManagers;

use App\Support\UiHelper;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Invoice';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(UiHelper::header('No. Invoice', 'Nomor tagihan resmi. Klik untuk menyalin.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('No. invoice disalin')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('issued_at')
                    ->label('Tgl Tagihan')
                    ->date('d M Y')
                    ->placeholder('—'),
                TextColumn::make('fieldOfTest.code')
                    ->label('Bidang')
                    ->badge()
                    ->placeholder('—'),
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
            ->defaultSort('id', 'desc')
            ->paginationMode(PaginationMode::Simple)
            ->defaultPaginationPageOption(25);
    }
}
