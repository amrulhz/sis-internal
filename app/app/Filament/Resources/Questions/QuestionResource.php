<?php

namespace App\Filament\Resources\Questions;

use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Filament\Resources\Questions\RelationManagers\OptionsRelationManager;
use App\Models\Question;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Bank Soal';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Pertanyaan';

    protected static ?string $modelLabel = 'Pertanyaan';

    protected static ?string $pluralModelLabel = 'Pertanyaan';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('exam_blueprint_id')
                ->label('Skema Uji')
                ->relationship('examBlueprint', 'code')
                ->searchable()
                ->required(),
            Select::make('question_type_id')
                ->label('Jenis Soal')
                ->relationship('questionType', 'name'),
            Select::make('competency_unit_id')
                ->label('Unit Kompetensi')
                ->relationship('competencyUnit', 'code')
                ->searchable(),
            TextInput::make('code')->label('Kode')->required()->maxLength(32),
            Select::make('question_format')
                ->label('Format')
                ->options([
                    'pilihan_ganda' => 'Pilihan Ganda',
                    'isian' => 'Isian',
                ])
                ->default('pilihan_ganda'),
            Toggle::make('is_active')->label('Aktif')->default(true),
            Textarea::make('question_text')->label('Teks Pertanyaan')->required()->rows(4)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'examBlueprint:id,code',
                'questionType:id,name',
                'competencyUnit:id,code',
            ])->withCount('options'))
            ->columns([
                TextColumn::make('code')
                    ->label(UiHelper::header('Kode', 'Kode unik butir pertanyaan.'))
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('examBlueprint.code')->label('Skema Uji')->badge(),
                TextColumn::make('questionType.name')->label('Jenis')->placeholder('—'),
                TextColumn::make('competencyUnit.code')->label('Unit')->placeholder('—'),
                TextColumn::make('question_text')
                    ->label('Pertanyaan')
                    ->limit(48)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->searchable(),
                TextColumn::make('options_count')
                    ->label(UiHelper::header('Opsi', 'Jumlah pilihan jawaban yang terdaftar pada soal ini.'))
                    ->alignment(Alignment::Center)
                    ->numeric(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('exam_blueprint_id')
                    ->label('Skema Uji')
                    ->relationship('examBlueprint', 'code')
                    ->searchable(),
                SelectFilter::make('question_type_id')
                    ->label('Jenis Soal')
                    ->relationship('questionType', 'name'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit pertanyaan'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getRelations(): array
    {
        return [OptionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestions::route('/'),
            'create' => CreateQuestion::route('/create'),
            'edit' => EditQuestion::route('/{record}/edit'),
        ];
    }
}
