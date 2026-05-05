<?php

use App\Http\Controllers\Api\V1\AttendanceController as ApiAttendanceController;
use App\Http\Controllers\Api\V1\AuthController as ApiAuthController;
use App\Http\Controllers\Api\V1\DashboardController as ApiDashboardController;
use App\Http\Controllers\Api\PpdbSyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/login', [ApiAuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [ApiAuthController::class, 'me']);
            Route::post('/logout', [ApiAuthController::class, 'logout']);
            Route::post('/device-tokens', [ApiAuthController::class, 'registerDeviceToken']);
        });
    });

    // Backward-compatible aliases for existing API consumers/tests.
    Route::post('/login', [ApiAuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [ApiAuthController::class, 'me']);
        Route::post('/logout', [ApiAuthController::class, 'logout']);
        Route::post('/user/fcm-token', [ApiAuthController::class, 'registerDeviceToken']);

        Route::get('/dashboard/summary', [ApiDashboardController::class, 'summary']);
        Route::get('/guru/dashboard', [ApiDashboardController::class, 'summary']);

        Route::prefix('attendance')->group(function () {
            Route::get('/sessions', [ApiAttendanceController::class, 'sessions']);
            Route::get('/sessions/{session}', [ApiAttendanceController::class, 'showSession']);
            Route::put('/sessions/{session}', [ApiAttendanceController::class, 'updateSession']);
            Route::get('/self', [ApiAttendanceController::class, 'self']);
        });

        Route::get('/guru/sessions', [ApiAttendanceController::class, 'sessions']);
        Route::get('/guru/sessions/{session}/students', [ApiAttendanceController::class, 'showSession']);
        Route::post('/guru/sessions/{session}/attendance', [ApiAttendanceController::class, 'updateSession']);
    });

    Route::middleware('ppdb.sync')->prefix('integrations/ppdb')->group(function () {
        Route::get('/health', [PpdbSyncController::class, 'health']);
        Route::post('/sync', [PpdbSyncController::class, 'sync']);
    });
});
