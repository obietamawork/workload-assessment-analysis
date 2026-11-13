<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // Selain batas 5 percobaan per email + IP (di LoginRequest), setiap IP dibatasi
    // 20 permintaan login per menit: menahan percobaan banyak email dari satu sumber
    // dan mencegah log keamanan dibanjiri.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
    Route::get('/import', [ImportController::class, 'create'])->name('import.create');
    Route::post('/import', [ImportController::class, 'store'])->middleware('throttle:10,1')->name('import.store');
    Route::post('/import/sample', [ImportController::class, 'storeSample'])->middleware('throttle:10,1')->name('import.sample');
    // Tombol analisis dibatasi 3 kali per menit supaya biaya AI tidak bisa disalahgunakan.
    Route::post('/analysis', [AnalysisController::class, 'store'])->middleware('throttle:3,1')->name('analysis.start');
    Route::get('/analysis/status', [AnalysisController::class, 'status'])->name('analysis.status');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
