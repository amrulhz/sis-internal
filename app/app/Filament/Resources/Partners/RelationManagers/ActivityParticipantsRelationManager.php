<?php

namespace App\Filament\Resources\Partners\RelationManagers;

use App\Support\UiHelper;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivityParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'activityParticipants';

    protected static ?string $title = 'Riwayat Kegiatan';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'activity:id,name',
                'certificationScheme:id,name',
                'testMethod:id,code,name',
            ]))
            ->columns([
                TextColumn::make('activity.name')
                    ->label('Kegiatan')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(32)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema')
                    ->limit(26)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('testMethod.code')
                    ->label('Metode')
                    ->badge()
                    ->placeholder('—'),
                IconColumn::make('is_dpt')
                    ->label(UiHelper::header('DPT', 'Daftar Pertanyaan Tertulis / Ujian Tertulis.'))
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('seat_number')
                    ->label('Kursi')
                    ->fontFamily(FontFamily::Mono)
                    ->alignment(Alignment::Center)
                    ->placeholder('—'),
                TextColumn::make('exam_date')
                    ->label('Tgl Uji')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'registered' => 'Terdaftar',
                        'approved' => 'Disetujui',
                        'attend' => 'Hadir',
                        'absence' => 'Tidak Hadir',
                        'cancelled' => 'Dibatalkan',
                        'rejected' => 'Ditolak',
                        default => (string) $state,
                    })
                    ->icon(fn (?string $state): Heroicon => match ($state) {
                        'attend' => Heroicon::OutlinedCheckCircle,
                        'approved' => Heroicon::OutlinedShieldCheck,
                        'registered' => Heroicon::OutlinedClock,
                        'absence', 'rejected', 'cancelled' => Heroicon::OutlinedXCircle,
                        default => Heroicon::OutlinedQuestionMarkCircle,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'attend' => 'success',
                        'approved' => 'info',
                        'registered' => 'primary',
                        'absence', 'rejected', 'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}
