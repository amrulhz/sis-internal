<?php

namespace App\Filament\Resources\Partners\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EducationsRelationManager extends RelationManager
{
    protected static string $relationship = 'educations';

    protected static ?string $title = 'Riwayat Pendidikan';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('educationLevel.name')
                    ->label('Strata')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('institution.name')
                    ->label('Institusi')
                    ->weight(FontWeight::SemiBold)
                    ->limit(32)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('major')
                    ->label('Kompetensi / Jurusan')
                    ->limit(28)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('year_in')
                    ->label('Masuk')
                    ->fontFamily(FontFamily::Mono)
                    ->alignment(Alignment::Center)
                    ->placeholder('—'),
                TextColumn::make('year_out')
                    ->label('Lulus')
                    ->fontFamily(FontFamily::Mono)
                    ->alignment(Alignment::Center)
                    ->placeholder('—'),
                IconColumn::make('is_current')
                    ->label('Saat Ini')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ]);
    }
}
