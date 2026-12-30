<?php

namespace App\Filament\Resources\Partners\RelationManagers;

use App\Models\ExamResult;
use App\Support\UiHelper;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class ExamResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'examResults';

    protected static ?string $title = 'Riwayat Hasil Uji';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('activity.name')
                    ->label('Kegiatan')
                    ->weight(FontWeight::SemiBold)
                    ->limit(32)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema')
                    ->limit(26)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('score')
                    ->label('Nilai')
                    ->numeric(2)
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->color(fn (ExamResult $record): string => (float) $record->score >= (float) ($record->standard_score ?? 0) ? 'success' : 'danger'),
                TextColumn::make('standard_score')
                    ->label('Standar')
                    ->numeric(2)
                    ->alignment(Alignment::End)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'competent' => 'Kompeten',
                        'not_competent' => 'Belum Kompeten',
                        'absent' => 'Absen',
                        'rescheduled' => 'Dijadwalkan Ulang',
                        'not_continued' => 'Tidak Dilanjutkan',
                        'aborted' => 'Gugur',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'competent' => 'success',
                        'not_competent' => 'danger',
                        'rescheduled' => 'info',
                        'absent', 'aborted', 'not_continued' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_approved')
                    ->label(UiHelper::header('Komite', 'Menandakan hasil sudah disetujui Komite Teknis.'))
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->paginationMode(PaginationMode::Simple)
            ->defaultPaginationPageOption(25);
    }
}
