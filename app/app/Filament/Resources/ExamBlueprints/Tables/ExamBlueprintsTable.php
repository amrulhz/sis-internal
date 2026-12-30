<?php

namespace App\Filament\Resources\ExamBlueprints\Tables;

use App\Models\ExamBlueprint;
use App\Support\UiHelper;
use Filament\Actions\Action;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExamBlueprintsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('questions'))
            ->columns([
                TextColumn::make('code')
                    ->label(UiHelper::header('Kode', 'Kode unik blueprint / skema ujian.'))
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema Sertifikasi')
                    ->weight(FontWeight::SemiBold)
                    ->limit(36)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->searchable(),
                TextColumn::make('questions_count')
                    ->label(UiHelper::header('Total Soal', 'Jumlah seluruh butir soal yang tersedia di bank soal untuk skema ini.'))
                    ->badge()
                    ->color('info')
                    ->alignment(Alignment::Center)
                    ->numeric(),
                TextColumn::make('questions_per_session')
                    ->label(UiHelper::header('Per Sesi', 'Jumlah soal yang ditarik untuk satu peserta dalam satu sesi ujian.'))
                    ->alignment(Alignment::Center)
                    ->numeric(),
                TextColumn::make('standard_score')
                    ->label(UiHelper::header('Standar Nilai', 'Nilai minimal (passing grade) agar peserta dinyatakan Kompeten.'))
                    ->alignment(Alignment::End)
                    ->numeric(2),
                TextColumn::make('duration_hours')
                    ->label(UiHelper::header('Jam', 'Durasi maksimal pengerjaan ujian dalam satuan jam.'))
                    ->alignment(Alignment::End)
                    ->numeric(2),
                IconColumn::make('has_active_composition')
                    ->label(UiHelper::header('Komposisi', 'Menandakan blueprint ini memiliki aturan komposisi soal aktif per unit kompetensi.'))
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
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draf',
                        'confirmed' => 'Dikonfirmasi',
                        'approved' => 'Disetujui',
                    ]),
            ])
            ->recordActions([
                UiHelper::editAction('Edit skema uji'),
                UiHelper::actionGroup([
                    Action::make('approve')
                        ->label('Setujui Skema Uji')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (ExamBlueprint $record): bool => $record->status !== 'approved')
                        ->requiresConfirmation()
                        ->action(fn (ExamBlueprint $record) => $record->update(['status' => 'approved'])),
                ], 'Aksi', 'Aksi skema uji'),
            ])
            ->defaultSort('id', 'desc');
    }
}
