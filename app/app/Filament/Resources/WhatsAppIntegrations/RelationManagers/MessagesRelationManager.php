<?php

namespace App\Filament\Resources\WhatsAppIntegrations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Riwayat Pesan';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('recipient')
                    ->label('Tujuan')
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('purpose')
                    ->label('Tujuan Pesan')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('template_name')
                    ->label('Template')
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'sent' => 'Terkirim',
                        'delivered' => 'Diterima',
                        'read' => 'Dibaca',
                        'failed' => 'Gagal',
                        'queued', 'pending' => 'Antrean',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'sent', 'delivered', 'read' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('sent_at')
                    ->label('Terkirim')
                    ->dateTime('d M Y H:i')
                    ->placeholder('—'),
                TextColumn::make('error_message')
                    ->label('Error')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->paginationMode(PaginationMode::Simple)
            ->defaultPaginationPageOption(25);
    }
}
