<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\ExamController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\WhatsAppController;
use App\Http\Controllers\CertificateVerificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/certificates/verify/{token}', [CertificateVerificationController::class, 'apiShow'])
        ->name('api.v1.certificates.verify');

    Route::get('/exam-results/verify/{token}', [ExamController::class, 'verify'])
        ->name('api.v1.exam-results.verify');

    Route::post('/webhooks/whatsapp', [WhatsAppController::class, 'webhook'])
        ->name('api.v1.webhooks.whatsapp');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/activities', [ActivityController::class, 'index'])
            ->name('api.v1.activities.index');
        Route::get('/activities/{activity}', [ActivityController::class, 'show'])
            ->name('api.v1.activities.show');
        Route::post('/activities/{activity}/participants/{participant}/cancel', [ActivityController::class, 'cancelParticipant'])
            ->name('api.v1.activities.participants.cancel');
        Route::post('/activities/{activity}/participants/{participant}/reschedule', [ActivityController::class, 'rescheduleParticipant'])
            ->name('api.v1.activities.participants.reschedule');

        Route::get('/exam-blueprints/{certificationScheme}', [ExamController::class, 'blueprint'])
            ->name('api.v1.exam-blueprints.show');
        Route::get('/exams/{participant}/intro', [ExamController::class, 'intro'])
            ->name('api.v1.exams.intro');
        Route::post('/exams/{participant}/submit', [ExamController::class, 'submit'])
            ->name('api.v1.exams.submit');
        Route::get('/exam-results/{examResult}/transcript', [ExamController::class, 'transcript'])
            ->name('api.v1.exam-results.transcript');

        Route::get('/invoices', [InvoiceController::class, 'index'])
            ->name('api.v1.invoices.index');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])
            ->name('api.v1.invoices.show');
        Route::post('/invoices/{invoice}/confirmations', [InvoiceController::class, 'storeConfirmation'])
            ->name('api.v1.invoices.confirmations.store');

        Route::post('/notifications/whatsapp', [WhatsAppController::class, 'send'])
            ->name('api.v1.notifications.whatsapp.send');
    });
});
