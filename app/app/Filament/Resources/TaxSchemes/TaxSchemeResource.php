<?php

namespace App\Filament\Resources\TaxSchemes;

use App\Filament\Resources\TaxSchemes\Pages\ListTaxSchemes;
use App\Models\TaxScheme;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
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

class TaxSchemeResource extends Resource
{
    protected static ?string $model = TaxScheme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Skema Pajak';

    protected static ?string $modelLabel = 'Skema Pajak';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(32),
            TextInput::make('name')->label('Nama Skema Pajak')->required()->maxLength(255),
            Toggle::make('is_active')->label('Aktif')->default(true),
            Repeater::make('details')
                ->label('Detail Tarif Pajak')
                ->relationship()
                ->schema([
                    Select::make('code')
                        ->label('Jenis')
                        ->options(['ppn' => 'PPN', 'pph' => 'PPh'])
                        ->required(),
                    TextInput::make('name')->label('Nama')->required(),
                    TextInput::make('rate_percent')->label('Tarif (%)')->numeric()->required(),
                    Toggle::make('is_active')->label('Aktif')->default(true),
                ])
                ->columns(4)
                ->columnSpanFull(),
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
                    ->label('Nama Skema')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->recordActions([UiHelper::editAction('Edit skema pajak')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTaxSchemes::route('/')];
    }
}
