<?php

namespace App\Filament\Resources\ExamBlueprints\Pages;

use App\Filament\Resources\ExamBlueprints\ExamBlueprintResource;
use App\Models\ExamBlueprint;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditExamBlueprint extends EditRecord
{
    protected static string $resource = ExamBlueprintResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirm')
                ->label('Confirm')
                ->color('info')
                ->visible(fn (ExamBlueprint $record): bool => $record->status === 'draft')
                ->action(function (ExamBlueprint $record): void {
                    $record->update(['status' => 'confirmed']);
                    Notification::make()->title('Skema uji dikonfirmasi.')->success()->send();
                }),
            Action::make('approve')
                ->label('Approve')
                ->color('success')
                ->visible(fn (ExamBlueprint $record): bool => $record->status !== 'approved')
                ->requiresConfirmation()
                ->action(function (ExamBlueprint $record): void {
                    $record->update(['status' => 'approved']);
                    Notification::make()->title('Skema uji disetujui.')->success()->send();
                }),
            Action::make('draft')
                ->label('Set Draft')
                ->color('gray')
                ->visible(fn (ExamBlueprint $record): bool => $record->status !== 'draft')
                ->action(fn (ExamBlueprint $record) => $record->update(['status' => 'draft'])),
        ];
    }
}
