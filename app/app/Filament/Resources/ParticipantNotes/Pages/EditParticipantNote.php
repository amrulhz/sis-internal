<?php

namespace App\Filament\Resources\ParticipantNotes\Pages;

use App\Filament\Resources\ParticipantNotes\ParticipantNoteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditParticipantNote extends EditRecord
{
    protected static string $resource = ParticipantNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
