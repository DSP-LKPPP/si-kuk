<?php

declare(strict_types=1);

use App\Http\Controllers\AdminSurveyFormController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalHomeController;
use App\Http\Controllers\SurveyAccessController;
use App\Http\Middleware\EnsureAdminPanelAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortalHomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [PortalAuthController::class, 'showLogin'])->name('portal.login');
    Route::post('/masuk', [PortalAuthController::class, 'login'])->name('portal.login.store');
    Route::get('/daftar', [PortalAuthController::class, 'showRegister'])->name('portal.register');
    Route::post('/daftar', [PortalAuthController::class, 'register'])->name('portal.register.store');
    Route::get('/auth/google', [PortalAuthController::class, 'redirectToGoogle'])->name('portal.auth.google');
    Route::get('/auth/google/callback', [PortalAuthController::class, 'handleGoogleCallback'])->name('portal.auth.google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::put('/profil', [PortalAuthController::class, 'updateProfile'])->name('portal.profile.update');
    Route::post('/profil/sinkron-data-lama', [PortalAuthController::class, 'syncLegacyAccount'])->name('portal.profile.sync-legacy');
    Route::get('/program/{assessmentSession:code}/kuesioner', [PortalHomeController::class, 'openProgram'])->name('portal.program.open');
    Route::post('/program/{assessmentSession:code}/kuesioner', [PortalHomeController::class, 'submitProgram'])->name('portal.program.submit');
    Route::post('/keluar', [PortalAuthController::class, 'logout'])->name('portal.logout');
});

Route::middleware(['auth', EnsureAdminPanelAccess::class])->prefix('admin')->group(function (): void {
    Route::post('/survey-forms/custom-store', [AdminSurveyFormController::class, 'store'])->name('admin.survey-forms.store');
    Route::put('/survey-forms/{surveyForm}/custom-update', [AdminSurveyFormController::class, 'update'])->name('admin.survey-forms.update');
});

Route::get('/k/{token}', SurveyAccessController::class)->name('survey.access');
Route::post('/k/{token}', [SurveyAccessController::class, 'submit'])->name('survey.access.submit');
