<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Support\DateQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /** 1日分の、全員の勤怠 */
    public function index(Request $request): View
    {
        $date = DateQuery::date($request);

        return view('admin.attendance.index', [
            'date' => $date,
            'attendances' => Attendance::with(['user', 'breaks'])
                ->whereDate('work_date', $date->toDateString())
                ->orderBy('clock_in_at')
                ->get(),
            'forgottenCount' => Attendance::forgotten(now())->count(),
        ]);
    }

    /** 退勤の押し忘れ */
    public function forgotten(): View
    {
        return view('admin.attendance.forgotten', [
            'attendances' => Attendance::with('user')->forgotten(now())->latest('work_date')->paginate(30),
        ]);
    }
}
