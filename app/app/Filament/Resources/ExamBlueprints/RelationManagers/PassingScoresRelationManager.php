<?php

namespace App\Filament\Resources\ExamBlueprints\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PassingScoresRelationManager extends RelationManager
{
    protected static string $relationship = 'passingScores';

    protected static ?string $title = 'Override Standar Nilai';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('institution.name')
                    ->label('Institusi')
                    ->weight(FontWeight::SemiBold)
                    ->placeholder('Global')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('standard_score')
                    ->label('Standar Nilai')
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->numeric(2),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->placeholder('—'),
                TextColumn::make('end_date')
                    ->label('Berakhir')
                    ->date('d M Y')
                    ->placeholder('—'),
                IconColumn::make('show_result')
                    ->label('Tampilkan')
                    ->alignment(Alignment::Center)
                    ->boolean(),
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
            ]);
    }
}
