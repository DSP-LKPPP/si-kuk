<?php

declare(strict_types=1);

use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\SurveyAccessController;
use App\Http\Controllers\AdminSurveyFormController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [PortalAuthController::class, 'showLogin'])->name('portal.login');
    Route::post('/masuk', [PortalAuthController::class, 'login'])->name('portal.login.store');
    Route::get('/daftar', [PortalAuthController::class, 'showRegister'])->name('portal.register');
    Route::post('/daftar', [PortalAuthController::class, 'register'])->name('portal.register.store');
});


Route::middleware('auth')->prefix('admin')->group(function (): void {
    Route::post('/survey-forms/custom-store', [AdminSurveyFormController::class, 'store'])->name('admin.survey-forms.store');
    Route::put('/survey-forms/{surveyForm}/custom-update', [AdminSurveyFormController::class, 'update'])->name('admin.survey-forms.update');
});

Route::get('/k/{token}', SurveyAccessController::class)->name('survey.access');

Route::post('/keluar', [PortalAuthController::class, 'logout'])->middleware('auth')->name('portal.logout');
