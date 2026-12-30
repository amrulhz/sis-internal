<?php

namespace App\Filament\Resources\QuestionTypes;

use App\Filament\Resources\QuestionTypes\Pages\ManageQuestionTypes;
use App\Models\QuestionType;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class QuestionTypeResource extends Resource
{
    protected static ?string $model = QuestionType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Bank Soal';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Jenis Soal';

    protected static ?string $modelLabel = 'Jenis Soal';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(32),
            TextInput::make('name')->label('Nama Jenis Soal')->required()->maxLength(128),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Jenis Soal')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->recordActions([UiHelper::editAction('Edit jenis soal')]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageQuestionTypes::route('/')];
    }
}
