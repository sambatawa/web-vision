<?php

use App\Http\Controllers\Api\InspectionApiController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [InspectionApiController::class, 'health']);
Route::get('/inspection', [InspectionApiController::class, 'index']);
Route::post('/inspection', [InspectionApiController::class, 'simulate']);
Route::post('/inspection/simulate', [InspectionApiController::class, 'simulate']);
Route::put('/settings', [InspectionApiController::class, 'updateSettings']);
