<?php

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\StaffController;
use App\Http\Middleware\RequireStaff;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));
    Route::get('/session', [StaffController::class, 'session']);
    Route::post('/pengesahan/hantar', [EmailVerificationController::class, 'send'])->middleware('throttle:8,60,otp-send');
    Route::post('/pengesahan/sah', [EmailVerificationController::class, 'verify'])->middleware('throttle:20,10,otp-verify');
    Route::post('/aduan', [ComplaintController::class, 'store'])->middleware('throttle:12,1,submit');
    Route::post('/semak', [ComplaintController::class, 'track'])->middleware('throttle:45,1,track');
    Route::post('/petugas/log-masuk', [StaffController::class, 'login'])->middleware('throttle:5,1,login');

    Route::middleware(['auth', 'auth.session', RequireStaff::class.':password'])->prefix('petugas')->group(function () {
        Route::post('/log-keluar', [StaffController::class, 'logout']);
        Route::post('/kata-laluan', [StaffController::class, 'changePassword'])->middleware('throttle:5,1,password');

        Route::middleware(RequireStaff::class)->group(function () {
            Route::get('/aduan', [StaffController::class, 'index']);
            Route::patch('/aduan/{complaint}/status', [StaffController::class, 'advance'])->whereNumber('complaint');
        });
    });
});
