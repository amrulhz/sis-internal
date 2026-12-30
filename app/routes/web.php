<?php

use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\InvoicePrintController;
use App\Http\Controllers\Portal\PesertaPortalController;
use App\Http\Controllers\Portal\PicPortalController;
use App\Http\Controllers\Portal\PortalAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/verify/certificate/{token}', [CertificateVerificationController::class, 'show'])
    ->name('certificates.verify');

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/invoices/{invoice}/print', [InvoicePrintController::class, 'printInvoice'])
        ->name('invoices.print');
    Route::get('/payment-confirmations/{confirmation}/print', [InvoicePrintController::class, 'printConfirmation'])
        ->name('payment-confirmations.print');
});

Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [PortalAuthController::class, 'home'])->name('home');
    Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PortalAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');

    Route::get('/activate', [PortalAuthController::class, 'showActivate'])->name('activate');
    Route::post('/activate', [PortalAuthController::class, 'requestActivation'])->middleware('throttle:10,1')->name('activate.submit');
    Route::get('/reset-password/{token}', [PortalAuthController::class, 'showResetPassword'])->name('reset-password');
    Route::post('/reset-password', [PortalAuthController::class, 'completeResetPassword'])->name('reset-password.submit');

    Route::prefix('peserta')->name('peserta.')->middleware('portal.auth:partner')->group(function () {
        Route::get('/', [PesertaPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/activities', [PesertaPortalController::class, 'activities'])->name('activities');
        Route::post('/activities/register', [PesertaPortalController::class, 'registerActivity'])->name('activities.register');
        Route::post('/activities/{participant}/cancel', [PesertaPortalController::class, 'cancelActivity'])->name('activities.cancel');
        Route::get('/exam-results', [PesertaPortalController::class, 'examResults'])->name('exam-results');
        Route::get('/exam-results/{examResult}/transcript', [PesertaPortalController::class, 'transcript'])->name('transcript');
        Route::get('/certificates', [PesertaPortalController::class, 'certificates'])->name('certificates');
        Route::get('/invoices', [PesertaPortalController::class, 'invoices'])->name('invoices');
        Route::post('/invoices/{invoice}/confirmations', [PesertaPortalController::class, 'storeConfirmation'])->name('invoices.confirmations.store');
        Route::post('/notifications/{notification}/read', [PesertaPortalController::class, 'markNotificationRead'])->name('notifications.read');
        Route::get('/profile', [PesertaPortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [PesertaPortalController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [PesertaPortalController::class, 'updatePassword'])->name('profile.password');
    });

    Route::prefix('pic')->name('pic.')->middleware('portal.auth:pic')->group(function () {
        Route::get('/', [PicPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/employees', [PicPortalController::class, 'employees'])->name('employees');
        Route::post('/employees', [PicPortalController::class, 'storeEmployee'])->name('employees.store');
        Route::get('/activities', [PicPortalController::class, 'activities'])->name('activities');
        Route::post('/activities/enroll', [PicPortalController::class, 'enrollEmployee'])->name('activities.enroll');
        Route::post('/activities/participants/{participant}/approve', [PicPortalController::class, 'approveEnrollment'])->name('activities.approve');
        Route::get('/results', [PicPortalController::class, 'results'])->name('results');
        Route::get('/certificates', [PicPortalController::class, 'certificates'])->name('certificates');
        Route::get('/invoices', [PicPortalController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/{invoice}', [PicPortalController::class, 'showInvoice'])->name('invoices.show');
        Route::get('/invoices/{invoice}/print', [PicPortalController::class, 'printInvoice'])->name('invoices.print');
        Route::post('/invoices/{invoice}/confirmations', [PicPortalController::class, 'storeConfirmation'])->name('invoices.confirmations.store');
        Route::get('/profile', [PicPortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [PicPortalController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [PicPortalController::class, 'updatePassword'])->name('profile.password');
    });
});
