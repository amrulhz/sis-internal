<?php

namespace App\Filament\Resources\ExamResults\Pages;

use App\Filament\Resources\ExamResults\ExamResultResource;
use App\Models\ExamResult;
use App\Services\GradeTranscriptService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditExamResult extends EditRecord
{
    protected static string $resource = ExamResultResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_transcript')
                ->label('Generate / Refresh Transkrip')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->action(function (ExamResult $record, GradeTranscriptService $service): void {
                    $transcript = $service->generateForExamResult($record);
                    if ($transcript === null) {
                        Notification::make()->title('Belum ada jawaban untuk dibuatkan transkrip.')->warning()->send();

                        return;
                    }
                    Notification::make()
                        ->title('Transkrip diperbarui')
                        ->body("Skor: {$transcript->overall_score} | Predikat: ".($transcript->predicate ?? '-'))
                        ->success()
                        ->send();
                }),
        ];
    }
}
