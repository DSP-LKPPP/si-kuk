<?php

declare(strict_types=1);

use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\SurveyAccessController;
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

Route::get('/k/{token}', SurveyAccessController::class)->name('survey.access');

Route::post('/keluar', [PortalAuthController::class, 'logout'])->middleware('auth')->name('portal.logout');
