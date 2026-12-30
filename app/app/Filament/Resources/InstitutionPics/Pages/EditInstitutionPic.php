<?php

namespace App\Filament\Resources\InstitutionPics\Pages;

use App\Filament\Actions\PortalAccountActions;
use App\Filament\Resources\InstitutionPics\InstitutionPicResource;
use Filament\Resources\Pages\EditRecord;

class EditInstitutionPic extends EditRecord
{
    protected static string $resource = InstitutionPicResource::class;

    protected function getHeaderActions(): array
    {
        return PortalAccountActions::all();
    }
}
