<?php

namespace App\Filament\Resources\Activities\RelationManagers;

use App\Models\Activity;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchemesRelationManager extends RelationManager
{
    protected static string $relationship = 'schemes';

    protected static ?string $title = 'Skema Kegiatan';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('activity_session_id')
                    ->label('Sesi')
                    ->options(function (RelationManager $livewire): array {
                        /** @var Activity $activity */
                        $activity = $livewire->getOwnerRecord();

                        return $activity->sessions()->pluck('name', 'id')->all();
                    })
                    ->required(),
                Select::make('certification_scheme_id')
                    ->label('Skema Sertifikasi')
                    ->relationship('certificationScheme', 'name')
                    ->searchable()
                    ->required(),
                Select::make('test_method_id')
                    ->label('Metode Uji')
                    ->relationship('testMethod', 'name')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session.code')->label('Sesi')->placeholder('—'),
                TextColumn::make('certificationScheme.name')->label('Skema Sertifikasi')->limit(38)->tooltip(fn (?string $state): ?string => $state)->searchable(),
                TextColumn::make('fieldOfTest.name')->label('Bidang Uji')->limit(22)->placeholder('—'),
                TextColumn::make('testMethod.name')->label('Metode Uji')->badge()->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                UiHelper::editAction('Edit skema kegiatan'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus skema kegiatan'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
