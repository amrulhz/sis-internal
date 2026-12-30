<?php

namespace App\Filament\Resources\FieldOfTests;

use App\Filament\Resources\FieldOfTests\Pages\ListFieldOfTests;
use App\Models\FieldOfTest;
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

class FieldOfTestResource extends Resource
{
    protected static ?string $model = FieldOfTest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Bidang Uji';

    protected static ?string $modelLabel = 'Bidang Uji';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(32),
            TextInput::make('name')->label('Nama Bidang Uji')->required()->maxLength(255),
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
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Bidang Uji')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->limit(52)
                    ->tooltip(fn (?string $state): ?string => $state),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->recordActions([UiHelper::editAction('Edit bidang uji')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFieldOfTests::route('/')];
    }
}
