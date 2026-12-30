<?php

namespace App\Filament\Resources\PassingScores\Pages;

use App\Filament\Resources\PassingScores\PassingScoreResource;
use App\Services\PassingScoreResolverService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;

class CreatePassingScore extends CreateRecord
{
    protected static string $resource = PassingScoreResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        app(PassingScoreResolverService::class)->validateDateRange(
            isset($data['institution_id']) && $data['institution_id'] !== '' ? (int) $data['institution_id'] : null,
            (int) $data['exam_blueprint_id'],
            Carbon::parse($data['start_date']),
            Carbon::parse($data['end_date']),
        );

        return $data;
    }
}
