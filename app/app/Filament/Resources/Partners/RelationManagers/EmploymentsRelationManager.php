<?php

namespace App\Filament\Resources\Partners\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmploymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'employments';

    protected static ?string $title = 'Riwayat Pekerjaan';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('institution.name')
                    ->label('Institusi')
                    ->weight(FontWeight::SemiBold)
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('position_title')
                    ->label('Jabatan')
                    ->limit(28)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('jobClassification.name')
                    ->label('Klasifikasi')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->placeholder('—'),
                TextColumn::make('end_date')
                    ->label('Selesai')
                    ->date('d M Y')
                    ->placeholder('—'),
                IconColumn::make('is_current')
                    ->label('Saat Ini')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ]);
    }
}
