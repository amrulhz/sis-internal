<?php

namespace App\Filament\Resources\TestMethods;

use App\Filament\Resources\TestMethods\Pages\ListTestMethods;
use App\Models\TestMethod;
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

class TestMethodResource extends Resource
{
    protected static ?string $model = TestMethod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Metode Uji';

    protected static ?string $modelLabel = 'Metode Uji';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(32),
            TextInput::make('name')->label('Nama Metode Uji')->required()->maxLength(255),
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
                    ->label('Nama Metode Uji')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->recordActions([UiHelper::editAction('Edit metode uji')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTestMethods::route('/')];
    }
}
