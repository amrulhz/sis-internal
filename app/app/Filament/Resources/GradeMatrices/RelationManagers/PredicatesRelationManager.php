<?php

namespace App\Filament\Resources\GradeMatrices\RelationManagers;

use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PredicatesRelationManager extends RelationManager
{
    protected static string $relationship = 'predicates';

    protected static ?string $title = 'Range Predikat';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('min_score')->label('Batas Bawah')->numeric()->required(),
            TextInput::make('max_score')->label('Batas Atas')->numeric()->required(),
            TextInput::make('predicate')->label('Predikat')->required()->maxLength(64),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('min_score')->label('Min')->numeric(2),
                TextColumn::make('max_score')->label('Max')->numeric(2),
                TextColumn::make('predicate')->label('Predikat')->badge(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                UiHelper::editAction('Edit predikat'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus predikat'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
