<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ReadController;
use Illuminate\Support\Facades\Route;

// API untuk aplikasi Flutter: hanya membaca. Impor, analisis, dan export tetap lewat website.
Route::prefix('v1')->group(function () {
    // Batas per IP; batas 5 percobaan per email + IP ada di AuthController.
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1,api-login');

    // Setiap permintaan diperiksa ulang: token harus ada, belum kedaluwarsa, dan punya izin "read".
    Route::middleware(['auth:sanctum', 'abilities:read', 'throttle:120,1,api'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/dashboard', [ReadController::class, 'dashboard']);
        Route::get('/activities', [ReadController::class, 'activities']);
        Route::get('/activities/{activity:activity_code}', [ReadController::class, 'activity']);
        Route::get('/groups', [ReadController::class, 'groups']);
        Route::get('/groups/{group:code}', [ReadController::class, 'groupDetail']);
        Route::get('/departments', [ReadController::class, 'departments']);
        Route::get('/departments/{department}', [ReadController::class, 'department'])->whereNumber('department');
        Route::get('/employees', [ReadController::class, 'employees']);
        Route::get('/employees/{employee:employee_code}', [ReadController::class, 'employeeDetail']);
    });
});
