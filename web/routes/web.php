<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\SecurityLogController;
use Illuminate\Support\Facades\Route;

// Catatan batas permintaan: argumen ketiga throttle (misalnya "analysis") adalah nama penghitung.
// Tanpa nama, semua fitur berbagi satu penghitung per pengguna, sehingga unduhan bisa
// mengunci tombol analisis.

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // Selain batas 5 percobaan per email + IP (di LoginRequest), setiap IP dibatasi
    // 20 permintaan login per menit: menahan percobaan banyak email dari satu sumber
    // dan mencegah log keamanan dibanjiri.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1,login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/import', [ImportController::class, 'create'])->name('import.create');
    Route::post('/import', [ImportController::class, 'store'])->middleware('throttle:10,1,import')->name('import.store');
    Route::post('/import/sample', [ImportController::class, 'storeSample'])->middleware('throttle:10,1,import')->name('import.sample');

    // Tombol analisis dibatasi 3 kali per menit supaya biaya AI tidak bisa disalahgunakan.
    Route::get('/analysis', [AnalysisController::class, 'index'])->name('analysis.index');
    Route::post('/analysis', [AnalysisController::class, 'store'])->middleware('throttle:3,1,analysis')->name('analysis.start');
    Route::get('/analysis/status', [AnalysisController::class, 'status'])->name('analysis.status');

    Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
    Route::get('/activities/{activity:activity_code}', [ActivityController::class, 'show'])->name('activities.show');
    Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/{group:code}', [GroupController::class, 'show'])->name('groups.show');
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/{department}', [DepartmentController::class, 'show'])->whereNumber('department')->name('departments.show');
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/{employee:employee_code}', [EmployeeController::class, 'show'])->name('employees.show');

    Route::get('/export', [ExportController::class, 'index'])->name('export.index');
    Route::middleware('throttle:10,1,export')->group(function () {
        Route::get('/export/results.json', [ExportController::class, 'results'])->name('export.results');
        Route::get('/export/excel', [ExportController::class, 'excel'])->name('export.excel');
        Route::get('/export/pdf', [ExportController::class, 'pdf'])->name('export.pdf');
    });

    Route::get('/security-log', [SecurityLogController::class, 'index'])->name('security-log.index');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
