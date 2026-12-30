<?php

namespace App\Filament\Resources\TukLocations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoomsRelationManager extends RelationManager
{
    protected static string $relationship = 'rooms';

    protected static ?string $title = 'Ruang TUK';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Ruang')
                    ->weight(FontWeight::SemiBold)
                    ->searchable(),
                TextColumn::make('size_label')
                    ->label('Ukuran')
                    ->placeholder('—'),
                TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->alignment(Alignment::Center)
                    ->numeric(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ]);
    }
}
