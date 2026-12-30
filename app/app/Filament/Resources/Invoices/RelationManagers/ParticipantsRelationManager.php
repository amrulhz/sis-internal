<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Support\UiHelper;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    protected static ?string $title = 'Rincian Peserta';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('snapshot_nia')
                    ->label(UiHelper::header('NIA', 'Snapshot NIA peserta saat invoice diterbitkan.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('NIA disalin')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('snapshot_name')
                    ->label('Nama')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('snapshot_position')
                    ->label('Jabatan')
                    ->limit(26)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('exam_location')
                    ->label('Lokasi')
                    ->limit(20)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('exam_date')
                    ->label('Tgl Uji')
                    ->date('d M Y')
                    ->placeholder('—'),
            ])
            ->paginationMode(PaginationMode::Simple)
            ->defaultPaginationPageOption(25);
    }
}
