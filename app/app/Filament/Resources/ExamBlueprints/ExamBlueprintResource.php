<?php

namespace App\Filament\Resources\ExamBlueprints;

use App\Filament\Resources\ExamBlueprints\Pages\CreateExamBlueprint;
use App\Filament\Resources\ExamBlueprints\Pages\EditExamBlueprint;
use App\Filament\Resources\ExamBlueprints\Pages\ListExamBlueprints;
use App\Filament\Resources\ExamBlueprints\RelationManagers\CompositionsRelationManager;
use App\Filament\Resources\ExamBlueprints\RelationManagers\PassingScoresRelationManager;
use App\Filament\Resources\ExamBlueprints\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\ExamBlueprints\Schemas\ExamBlueprintForm;
use App\Filament\Resources\ExamBlueprints\Tables\ExamBlueprintsTable;
use App\Models\ExamBlueprint;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ExamBlueprintResource extends Resource
{
    protected static ?string $model = ExamBlueprint::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Bank Soal';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Skema Uji';

    protected static ?string $modelLabel = 'Skema Uji';

    protected static ?string $pluralModelLabel = 'Skema Uji';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return ExamBlueprintForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExamBlueprintsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            QuestionsRelationManager::class,
            CompositionsRelationManager::class,
            PassingScoresRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExamBlueprints::route('/'),
            'create' => CreateExamBlueprint::route('/create'),
            'edit' => EditExamBlueprint::route('/{record}/edit'),
        ];
    }
}
