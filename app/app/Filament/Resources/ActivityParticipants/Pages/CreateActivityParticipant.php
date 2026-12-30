<?php

namespace App\Filament\Resources\ActivityParticipants\Pages;

use App\Filament\Resources\ActivityParticipants\ActivityParticipantResource;
use App\Services\ActivityRegistrationService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateActivityParticipant extends CreateRecord
{
    protected static string $resource = ActivityParticipantResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(ActivityRegistrationService::class)->register($data);
    }
}
