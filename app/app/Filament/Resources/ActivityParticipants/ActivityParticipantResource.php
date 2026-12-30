<?php

namespace App\Filament\Resources\ActivityParticipants;

use App\Filament\Resources\ActivityParticipants\Pages\CreateActivityParticipant;
use App\Filament\Resources\ActivityParticipants\Pages\EditActivityParticipant;
use App\Filament\Resources\ActivityParticipants\Pages\ListActivityParticipants;
use App\Filament\Resources\ActivityParticipants\Schemas\ActivityParticipantForm;
use App\Filament\Resources\ActivityParticipants\Tables\ActivityParticipantsTable;
use App\Models\ActivityParticipant;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ActivityParticipantResource extends Resource
{
    protected static ?string $model = ActivityParticipant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Kegiatan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Peserta Kegiatan';

    protected static ?string $modelLabel = 'Peserta Kegiatan';

    protected static ?string $pluralModelLabel = 'Peserta Kegiatan';

    public static function form(Schema $schema): Schema
    {
        return ActivityParticipantForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivityParticipantsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityParticipants::route('/'),
            'create' => CreateActivityParticipant::route('/create'),
            'edit' => EditActivityParticipant::route('/{record}/edit'),
        ];
    }
}
