<?php

use App\Http\Controllers\InspectionExportController;
use App\Http\Controllers\InspectionPageController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [InspectionPageController::class, 'dashboard'])->name('home');
    Route::get('/dashboard', [InspectionPageController::class, 'dashboard'])->name('dashboard');
    Route::get('/riwayat', [InspectionPageController::class, 'history'])->name('history');
    Route::get('/riwayat/export/pdf', [InspectionExportController::class, 'pdf'])->name('history.export.pdf');
    Route::get('/riwayat/export/excel', [InspectionExportController::class, 'excel'])->name('history.export.excel');
    Route::get('/pengaturan', [InspectionPageController::class, 'settings'])->name('settings');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::put('/pengaturan/simpan', [InspectionPageController::class, 'updateSettings'])->name('settings.update');

    Route::get('/pengguna', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/pengguna/list', [UserManagementController::class, 'list'])->name('users.list');
    Route::post('/pengguna', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/pengguna/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::post('/pengguna/{user}/reset-code', [UserManagementController::class, 'generateResetCode'])->name('users.reset-code');
    Route::delete('/pengguna/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
});

require __DIR__.'/auth.php';
