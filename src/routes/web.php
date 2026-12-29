<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CorrectionController;
use App\Http\Controllers\CorrectionRequestController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\PunchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// 会員登録、ログイン、ログアウト、メール認証のURLはFortifyが登録する

Route::get('/', fn (Request $request) => redirect()->route(match (true) {
    $request->user() === null => 'login',
    $request->user()->isAdmin() => 'admin.attendance.index',
    default => 'attendance.create',
}));

Route::middleware('guest')->group(function () {
    Route::get('admin/login', [Admin\LoginController::class, 'create'])->name('admin.login');
    Route::post('admin/login', [Admin\LoginController::class, 'store'])->middleware('throttle:login');
    Route::post('demo/reset', [DemoController::class, 'reset'])->middleware('throttle:3,1')->name('demo.reset');
});
Route::post('admin/logout', [Admin\LoginController::class, 'destroy'])->middleware('auth')->name('admin.logout');

Route::middleware(['auth', 'verified'])->group(function () {
    // 一般ユーザー
    Route::middleware('role:staff')->prefix('attendance')->group(function () {
        Route::get('/', [AttendanceController::class, 'create'])->name('attendance.create');
        Route::get('list', [AttendanceController::class, 'index'])->name('attendance.index');

        Route::controller(PunchController::class)->name('punch.')->group(function () {
            Route::post('clock-in', 'clockIn')->name('clock-in');
            Route::post('break-start', 'startBreak')->name('break-start');
            Route::post('break-end', 'endBreak')->name('break-end');
            Route::post('clock-out', 'clockOut')->name('clock-out');
        });
    });

    // 一般ユーザーと管理者
    Route::whereNumber(['attendance', 'correctionRequest', 'user'])->group(function () {
        Route::get('attendance/{attendance}', [AttendanceController::class, 'show'])->name('attendance.show');
        Route::patch('attendance/{attendance}', [CorrectionController::class, 'store'])->name('attendance.correct');
        Route::get('stamp_correction_request/list', [CorrectionRequestController::class, 'index'])->name('corrections.index');

        // 管理者
        Route::middleware('role:admin')->group(function () {
            Route::get('stamp_correction_request/approve/{correctionRequest}', [CorrectionRequestController::class, 'show'])->name('corrections.show');
            Route::patch('stamp_correction_request/approve/{correctionRequest}', [CorrectionController::class, 'approve'])->name('correction.approve');

            Route::prefix('admin')->name('admin.')->group(function () {
                Route::get('attendance/list', [Admin\AttendanceController::class, 'index'])->name('attendance.index');
                Route::get('attendance/forgotten', [Admin\AttendanceController::class, 'forgotten'])->name('attendance.forgotten');
                Route::get('attendance/staff/{user}', [Admin\StaffController::class, 'show'])->name('staff.show');
                Route::get('attendance/staff/{user}/csv', [Admin\StaffController::class, 'export'])->name('staff.csv');
                Route::get('staff/list', [Admin\StaffController::class, 'index'])->name('staff.index');
            });
        });
    });
});
