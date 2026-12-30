<?php

namespace App\Filament\Resources\ParticipantNotes;

use App\Filament\Resources\ParticipantNotes\Pages\CreateParticipantNote;
use App\Filament\Resources\ParticipantNotes\Pages\EditParticipantNote;
use App\Filament\Resources\ParticipantNotes\Pages\ListParticipantNotes;
use App\Filament\Resources\ParticipantNotes\Schemas\ParticipantNoteForm;
use App\Filament\Resources\ParticipantNotes\Tables\ParticipantNotesTable;
use App\Models\ParticipantNote;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ParticipantNoteResource extends Resource
{
    protected static ?string $model = ParticipantNote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Keterangan Peserta (Legacy)';

    protected static ?string $modelLabel = 'Keterangan Peserta';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ParticipantNoteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ParticipantNotesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListParticipantNotes::route('/'),
            'create' => CreateParticipantNote::route('/create'),
            'edit' => EditParticipantNote::route('/{record}/edit'),
        ];
    }
}
