<?php

namespace App\Filament\Resources\ExamResults\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class AnswersRelationManager extends RelationManager
{
    protected static string $relationship = 'answers';

    protected static ?string $title = 'Rincian Jawaban';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['question:id,code,question_text', 'questionOption:id,answer_text']))
            ->columns([
                TextColumn::make('question.code')
                    ->label('Kode Soal')
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—'),
                TextColumn::make('question.question_text')
                    ->label('Pertanyaan')
                    ->limit(44)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('questionOption.answer_text')
                    ->label('Jawaban Dipilih')
                    ->limit(36)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                IconColumn::make('is_correct')
                    ->label('Benar?')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->paginationMode(PaginationMode::Simple)
            ->defaultPaginationPageOption(25);
    }
}
