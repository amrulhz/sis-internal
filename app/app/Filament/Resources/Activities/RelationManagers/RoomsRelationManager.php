<?php

namespace App\Filament\Resources\Activities\RelationManagers;

use App\Models\Activity;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoomsRelationManager extends RelationManager
{
    protected static string $relationship = 'rooms';

    protected static ?string $title = 'Ruang Uji';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('activity_scheme_id')
                    ->label('Skema Kegiatan')
                    ->options(function (RelationManager $livewire): array {
                        /** @var Activity $activity */
                        $activity = $livewire->getOwnerRecord();

                        return $activity->schemes()->pluck('code', 'id')->all();
                    })
                    ->searchable()
                    ->required(),
                Select::make('tuk_room_id')
                    ->label('Ruang TUK')
                    ->options(function (RelationManager $livewire): array {
                        /** @var Activity $activity */
                        $activity = $livewire->getOwnerRecord();

                        return $activity->tukLocation?->rooms()->pluck('name', 'id')->all() ?? [];
                    })
                    ->searchable()
                    ->required(),
                TextInput::make('code')->label('Kode Ruang')->maxLength(64),
                TextInput::make('quota')->label('Kuota Ruang')->numeric()->default(30)->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tukRoom.name')->label('Ruang TUK')->searchable()->placeholder('—'),
                TextColumn::make('session.code')->label('Sesi')->placeholder('—'),
                TextColumn::make('activityScheme.certificationScheme.name')->label('Skema')->limit(32)->tooltip(fn (?string $state): ?string => $state)->placeholder('—'),
                TextColumn::make('quota')->label('Kuota')->numeric(),
                TextColumn::make('scheme_priority')->label('Prioritas')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                UiHelper::editAction('Edit ruang'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus ruang'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
