<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\MonthlyAttendance;
use App\Services\TimeClock;
use App\Support\DateQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function create(Request $request, TimeClock $clock): View
    {
        return view('attendance.create', [
            'status' => $clock->status($request->user()),
            'attendance' => $clock->current($request->user())?->load('breaks'),
            'forgotten' => $request->user()->attendances()->forgotten(now())->orderBy('work_date')->get(),
        ]);
    }

    public function index(Request $request): View
    {
        return view('attendance.index', [
            'monthly' => MonthlyAttendance::for($request->user(), DateQuery::month($request)),
        ]);
    }

    public function show(Request $request, Attendance $attendance): View
    {
        Gate::authorize('view', $attendance);

        return view('attendance.show', [
            'attendance' => $attendance->load(['user', 'breaks', 'pendingCorrection.breaks']),
            'history' => $attendance->correctionRequests()->with('approver')->latest('id')->get(),
        ]);
    }
}
