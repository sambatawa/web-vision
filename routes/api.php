<?php

use App\Http\Controllers\Api\InspectionApiController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::get('/health', [InspectionApiController::class, 'health']);

Route::middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
])->group(function () {
    Route::middleware('inspection.api')->group(function () {
        Route::get('/inspection', [InspectionApiController::class, 'index'])
            ->middleware('throttle:120,1');
        Route::post('/inspection', [InspectionApiController::class, 'store'])
            ->middleware('throttle:60,1');

        if (app()->environment('local', 'testing')) {
            Route::post('/inspection/simulate', [InspectionApiController::class, 'simulate'])
                ->middleware('throttle:30,1');
        }
    });

    Route::middleware(['inspection.api:admin', 'throttle:30,1'])->group(function () {
        Route::put('/settings', [InspectionApiController::class, 'updateSettings']);
    });
});
