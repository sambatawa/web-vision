<?php

use App\Http\Controllers\InspectionExportController;
use App\Http\Controllers\InspectionPageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InspectionPageController::class, 'dashboard'])->name('home');
Route::get('/dashboard', [InspectionPageController::class, 'dashboard'])->name('dashboard');
Route::get('/riwayat', [InspectionPageController::class, 'history'])->name('history');
Route::get('/riwayat/export/pdf', [InspectionExportController::class, 'pdf'])->name('history.export.pdf');
Route::get('/riwayat/export/excel', [InspectionExportController::class, 'excel'])->name('history.export.excel');
Route::get('/pengaturan', [InspectionPageController::class, 'settings'])->name('settings');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
