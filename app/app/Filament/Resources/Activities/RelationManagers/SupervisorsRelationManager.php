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

class SupervisorsRelationManager extends RelationManager
{
    protected static string $relationship = 'supervisors';

    protected static ?string $title = 'Pengawas / Support';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('activity_room_id')
                    ->label('Ruang Uji')
                    ->options(function (RelationManager $livewire): array {
                        /** @var Activity $activity */
                        $activity = $livewire->getOwnerRecord();

                        return $activity->rooms()
                            ->with(['tukRoom:id,name', 'activityScheme:id,code'])
                            ->get()
                            ->mapWithKeys(fn ($room) => [$room->id => $room->display_name])
                            ->all();
                    })
                    ->searchable()
                    ->required(),
                TextInput::make('name')->label('Nama Pengawas / Support')->required()->maxLength(128),
                TextInput::make('max_participants')->label('Kapasitas Peserta Diawasi')->numeric()->default(30)->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Pengawas')->searchable(),
                TextColumn::make('room.tukRoom.name')->label('Ruang')->placeholder('—'),
                TextColumn::make('max_participants')->label('Kapasitas')->numeric(),
                TextColumn::make('auth_code_1')->label('Auth Code 1')->copyable()->placeholder('—'),
                TextColumn::make('auth_code_2')->label('Auth Code 2')->copyable()->placeholder('—'),
                TextColumn::make('auth_code_3')->label('Auth Code 3')->copyable()->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                UiHelper::editAction('Edit pengawas'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus pengawas'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
