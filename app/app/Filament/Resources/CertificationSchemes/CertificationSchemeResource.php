<?php

namespace App\Filament\Resources\CertificationSchemes;

use App\Filament\Resources\CertificationSchemes\Pages\CreateCertificationScheme;
use App\Filament\Resources\CertificationSchemes\Pages\EditCertificationScheme;
use App\Filament\Resources\CertificationSchemes\Pages\ListCertificationSchemes;
use App\Filament\Resources\CertificationSchemes\RelationManagers\CompetencyUnitsRelationManager;
use App\Filament\Resources\CertificationSchemes\Schemas\CertificationSchemeForm;
use App\Filament\Resources\CertificationSchemes\Tables\CertificationSchemesTable;
use App\Models\CertificationScheme;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CertificationSchemeResource extends Resource
{
    protected static ?string $model = CertificationScheme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Skema Sertifikasi';

    protected static ?string $modelLabel = 'Skema Sertifikasi';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CertificationSchemeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CertificationSchemesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [CompetencyUnitsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificationSchemes::route('/'),
            'create' => CreateCertificationScheme::route('/create'),
            'edit' => EditCertificationScheme::route('/{record}/edit'),
        ];
    }
}
