<?php

namespace App\Filament\Resources\ExamBlueprints\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompositionsRelationManager extends RelationManager
{
    protected static string $relationship = 'compositions';

    protected static ?string $title = 'Komposisi Soal';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->fontFamily(FontFamily::Mono),
                TextColumn::make('language_code')
                    ->label('Bahasa')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => 'Disetujui',
                        'confirmed' => 'Dikonfirmasi',
                        'draft' => 'Draf',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'confirmed' => 'info',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('approved_at')
                    ->label('Disetujui')
                    ->dateTime('d M Y H:i')
                    ->placeholder('—'),
            ]);
    }
}
