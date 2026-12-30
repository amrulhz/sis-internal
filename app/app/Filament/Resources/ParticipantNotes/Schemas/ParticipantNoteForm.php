<?php

namespace App\Filament\Resources\ParticipantNotes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ParticipantNoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Label Keterangan')
                    ->required()
                    ->maxLength(255),
                TextInput::make('legacy_id')
                    ->label('Legacy ID')
                    ->numeric()
                    ->disabled(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
