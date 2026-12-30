<?php

namespace App\Filament\Resources\CertificationSchemes\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompetencyUnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'competencyUnits';

    protected static ?string $title = 'Unit Kompetensi';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Unit')
                    ->badge()
                    ->fontFamily(FontFamily::Mono)
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Judul Unit')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(56)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ]);
    }
}
