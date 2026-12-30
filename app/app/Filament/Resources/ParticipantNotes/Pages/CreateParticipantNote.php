<?php

namespace App\Filament\Resources\ParticipantNotes\Pages;

use App\Filament\Resources\ParticipantNotes\ParticipantNoteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateParticipantNote extends CreateRecord
{
    protected static string $resource = ParticipantNoteResource::class;
}
