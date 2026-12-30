<?php

namespace App\Filament\Resources\GradeMatrices\RelationManagers;

use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GradesRelationManager extends RelationManager
{
    protected static string $relationship = 'grades';

    protected static ?string $title = 'Range Grade';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('min_score')->label('Batas Bawah')->numeric()->required(),
            TextInput::make('max_score')->label('Batas Atas')->numeric()->required(),
            TextInput::make('grade')->label('Grade')->required()->maxLength(32),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('min_score')->label('Min')->numeric(2),
                TextColumn::make('max_score')->label('Max')->numeric(2),
                TextColumn::make('grade')->label('Grade')->badge(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                UiHelper::editAction('Edit grade'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus grade'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
