<?php

namespace App\Filament\Resources\Questions\RelationManagers;

use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'options';

    protected static ?string $title = 'Opsi Jawaban';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('answer_text')->label('Jawaban')->required()->rows(3)->columnSpanFull(),
            Toggle::make('is_correct')->label('Jawaban Benar?'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('answer_text')->label('Opsi Jawaban')->limit(70),
                IconColumn::make('is_correct')->label('Benar')->boolean(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                UiHelper::editAction('Edit opsi jawaban'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus opsi jawaban'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
