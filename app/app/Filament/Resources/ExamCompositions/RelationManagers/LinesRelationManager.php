<?php

namespace App\Filament\Resources\ExamCompositions\RelationManagers;

use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'Rincian Komposisi';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('competency_unit_id')
                ->label('Unit Kompetensi')
                ->relationship('competencyUnit', 'code')
                ->searchable(),
            Select::make('question_type_id')
                ->label('Jenis Soal')
                ->relationship('questionType', 'name'),
            TextInput::make('question_count')->label('Jumlah Soal')->numeric()->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('competencyUnit.code')->label('Unit Kompetensi'),
                TextColumn::make('questionType.name')->label('Jenis Soal')->badge(),
                TextColumn::make('question_count')->label('Jumlah Soal')->numeric(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                UiHelper::editAction('Edit rincian'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus rincian'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
