<?php

namespace App\Filament\Resources\Partners;

use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Resources\Partners\RelationManagers\ActivityParticipantsRelationManager;
use App\Filament\Resources\Partners\RelationManagers\CertificatesRelationManager;
use App\Filament\Resources\Partners\RelationManagers\EducationsRelationManager;
use App\Filament\Resources\Partners\RelationManagers\EmploymentsRelationManager;
use App\Filament\Resources\Partners\RelationManagers\ExamResultsRelationManager;
use App\Filament\Resources\Partners\Schemas\PartnerForm;
use App\Filament\Resources\Partners\Tables\PartnersTable;
use App\Models\Partner;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Kontak';

    protected static ?string $navigationLabel = 'Peserta / Asesor';

    protected static ?string $modelLabel = 'Kontak Partner';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'nia', 'nik', 'email'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('institution:id,name');
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Partner $record */
        $category = match ($record->category) {
            'asesi' => 'Asesi',
            'asesor' => 'Asesor',
            'expert' => 'Tenaga Ahli',
            default => (string) $record->category,
        };

        return array_filter([
            'NIA' => $record->nia,
            'Kategori' => $category,
            'Institusi' => $record->institution?->name,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return PartnerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ActivityParticipantsRelationManager::class,
            ExamResultsRelationManager::class,
            CertificatesRelationManager::class,
            EmploymentsRelationManager::class,
            EducationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartners::route('/'),
            'create' => CreatePartner::route('/create'),
            'edit' => EditPartner::route('/{record}/edit'),
        ];
    }
}
