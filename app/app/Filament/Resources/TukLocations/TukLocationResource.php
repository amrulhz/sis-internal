<?php

namespace App\Filament\Resources\TukLocations;

use App\Filament\Resources\TukLocations\Pages\CreateTukLocation;
use App\Filament\Resources\TukLocations\Pages\EditTukLocation;
use App\Filament\Resources\TukLocations\Pages\ListTukLocations;
use App\Filament\Resources\TukLocations\RelationManagers\RoomsRelationManager;
use App\Filament\Resources\TukLocations\Schemas\TukLocationForm;
use App\Filament\Resources\TukLocations\Tables\TukLocationsTable;
use App\Models\TukLocation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TukLocationResource extends Resource
{
    protected static ?string $model = TukLocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'TUK';

    protected static ?string $modelLabel = 'Tempat Uji Kompetensi';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TukLocationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TukLocationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [RoomsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTukLocations::route('/'),
            'create' => CreateTukLocation::route('/create'),
            'edit' => EditTukLocation::route('/{record}/edit'),
        ];
    }
}
