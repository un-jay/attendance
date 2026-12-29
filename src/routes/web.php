<?php

use App\Http\Controllers\CorrectionController;
use App\Http\Controllers\PunchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware('role:staff')->controller(PunchController::class)->prefix('attendance')->name('punch.')->group(function () {
        Route::post('clock-in', 'clockIn')->name('clock-in');
        Route::post('break-start', 'startBreak')->name('break-start');
        Route::post('break-end', 'endBreak')->name('break-end');
        Route::post('clock-out', 'clockOut')->name('clock-out');
    });

    Route::patch('attendance/{attendance}', [CorrectionController::class, 'store'])
        ->whereNumber('attendance')->name('attendance.correct');

    Route::patch('stamp_correction_request/approve/{correctionRequest}', [CorrectionController::class, 'approve'])
        ->middleware('role:admin')->whereNumber('correctionRequest')->name('correction.approve');
});
