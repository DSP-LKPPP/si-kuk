<?php

declare(strict_types=1);

use App\Http\Controllers\Api\MockAssessmentSessionController;
use Illuminate\Support\Facades\Route;

if (app()->environment(['local', 'testing'])) {
    Route::get('/demo/assessment-sessions', MockAssessmentSessionController::class)
        ->middleware('throttle:30,1')
        ->name('api.demo.assessment-sessions');
}
