<?php

namespace App\Filament\Resources\ParticipantNotes\Tables;

use App\Support\UiHelper;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParticipantNotesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('legacy_id')
                    ->label(UiHelper::header('ID Legacy', 'ID referensi catatan dari sistem Odoo lama.'))
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Label Keterangan')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->limit(48)
                    ->tooltip(fn (?string $state): ?string => $state),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('legacy_id')
            ->recordActions([
                UiHelper::editAction('Edit label keterangan'),
            ]);
    }
}
